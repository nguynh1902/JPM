import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import axiosClient from '../api/axiosClient'

const MAX_CART_ITEMS = 200
const SYNC_DEBOUNCE_MS = 350

export function getCartItemKey(item) {
  if (!item) return ''
  const code = String(item.ma_phu_tung || item.ma_san_pham || '')
  const model = String(item.model_may || '').trim()
  return `${code}::${model}`
}

export const useCartStore = defineStore('cart', () => {
  // ─── STATE ────────────────────────────────────────────────
  let rawData = []
  try {
    rawData = JSON.parse(localStorage.getItem('jpm_cart') || '[]')
    if (!Array.isArray(rawData)) rawData = []
  } catch {
    rawData = []
  }
  const items = ref(rawData.filter(i => i && i.ma_phu_tung && i.ten_phu_tung).slice(0, MAX_CART_ITEMS))

  let syncTimer = null
  let syncSeq = 0
  let mutationSeq = 0
  let storageBound = false

  function readLocalCart() {
    try {
      const parsed = JSON.parse(localStorage.getItem('jpm_cart') || '[]')
      if (!Array.isArray(parsed)) return []
      return parsed.filter(i => i && i.ma_phu_tung && i.ten_phu_tung).slice(0, MAX_CART_ITEMS)
    } catch {
      return []
    }
  }

  // Đồng bộ giỏ hàng tức thì giữa nhiều tab cùng mở trên trình duyệt
  if (typeof window !== 'undefined' && !storageBound) {
    storageBound = true
    window.addEventListener('storage', (event) => {
      if (event.key === 'jpm_cart') {
        mutationSeq++
        items.value = readLocalCart()
      }
    })
  }

  // ─── GETTERS ──────────────────────────────────────────────
  const totalItems = computed(() => items.value.length)

  const totalQuantity = computed(() =>
    items.value.reduce((sum, item) => sum + (Number(item.quantity) || 0), 0)
  )

  // ─── HELPERS ──────────────────────────────────────────────
  function scheduleCloudSync(immediate = false) {
    if (!localStorage.getItem('auth_token')) return Promise.resolve()

    const currentSeq = ++syncSeq
    const mutSeqAtSync = mutationSeq
    const snapshot = items.value.slice(0, MAX_CART_ITEMS)

    const runSync = () => {
      syncTimer = null
      if (currentSeq !== syncSeq) return Promise.resolve()
      return axiosClient
        .post('/client/profile/cart', { cart_data: snapshot })
        .then((res) => {
          if (currentSeq === syncSeq && mutationSeq === mutSeqAtSync && Array.isArray(res?.cart_data)) {
            if (res.cart_data.length !== items.value.length) {
              items.value = res.cart_data.slice(0, MAX_CART_ITEMS)
              persist({ syncCloud: false })
            }
          }
          return res
        })
        .catch(e => console.error('Lỗi sync giỏ hàng', e))
    }

    if (syncTimer) {
      clearTimeout(syncTimer)
      syncTimer = null
    }

    if (immediate) {
      return runSync()
    }
    return new Promise((resolve) => {
      syncTimer = setTimeout(() => {
        runSync().finally(resolve)
      }, SYNC_DEBOUNCE_MS)
    })
  }

  function persist({ syncCloud = true, immediate = false } = {}) {
    try {
      localStorage.setItem('jpm_cart', JSON.stringify(items.value))
    } catch (e) {
      console.error('Lỗi lưu localStorage giỏ hàng', e)
    }
    if (syncCloud) {
      return scheduleCloudSync(immediate)
    }
    return Promise.resolve()
  }

  async function fetchFromCloud() {
    if (!localStorage.getItem('auth_token')) return

    const seqBeforeFetch = mutationSeq
    try {
      const res = await axiosClient.get('/client/profile/cart')
      // Nếu người dùng vừa thao tác (xóa/gửi báo giá/thêm món) trong lúc đang tải cloud, bỏ qua dữ liệu cloud cũ để không ghi đè
      if (mutationSeq !== seqBeforeFetch) return

      const cloudCart = Array.isArray(res?.cart_data) ? [...res.cart_data] : []
      const localCart = items.value

      if (localCart.length === 0) {
        // Không cần POST ngược lên server nếu giỏ cục bộ rỗng
        items.value = cloudCart.slice(0, MAX_CART_ITEMS)
        persist({ syncCloud: false })
        return
      }

      if (cloudCart.length > 0 || localCart.length > 0) {
        localCart.forEach(localItem => {
          const localKey = getCartItemKey(localItem)
          const existing = cloudCart.find(c => getCartItemKey(c) === localKey)
          if (existing) {
            existing.quantity = Math.max(Number(existing.quantity) || 1, Number(localItem.quantity) || 1)
          } else if (cloudCart.length < MAX_CART_ITEMS) {
            cloudCart.push(localItem)
          }
        })

        items.value = cloudCart.slice(0, MAX_CART_ITEMS)
        await persist({ syncCloud: true, immediate: true })
      }
    } catch (error) {
      console.error('Lỗi tải giỏ hàng từ cloud', error)
    }
  }

  function findItemIndex(keyOrCode, modelMay = null) {
    const target = String(keyOrCode || '')
    if (modelMay !== null && modelMay !== undefined) {
      const m = String(modelMay || '').trim()
      return items.value.findIndex(
        i => i.ma_phu_tung === target && String(i.model_may || '').trim() === m
      )
    }
    const byKey = items.value.findIndex(i => getCartItemKey(i) === target)
    if (byKey !== -1) return byKey
    return items.value.findIndex(i => i.ma_phu_tung === target)
  }

  // ─── ACTIONS ──────────────────────────────────────────────
  function addItem(product, quantity = 1) {
    const qty = Math.min(9999, Math.max(1, parseInt(quantity, 10) || 1))
    const ma_item = product.ma_phu_tung || product.ma_san_pham
    if (!ma_item) return false
    mutationSeq++
    const modelMay = String(product.model_may || '').trim() || null

    const existing = items.value.find(
      i => i.ma_phu_tung === ma_item && (String(i.model_may || '').trim() || null) === modelMay
    )
    if (existing) {
      existing.quantity = Math.min(9999, (Number(existing.quantity) || 0) + qty)
    } else {
      if (items.value.length >= MAX_CART_ITEMS) {
        return false
      }
      const isSanPham = !!(product.ma_san_pham && !product.ma_phu_tung) || product.loai_san_pham === 'san_pham'
      const hasGia = product.gia_ban && parseFloat(product.gia_ban) > 0
      items.value.push({
        id: product.id,
        ma_phu_tung: ma_item,
        model_may: modelMay,
        ten_phu_tung: product.ten_phu_tung || product.ten_san_pham,
        hinh_anh: product.hinh_anh || product.hinh_anh_chinh || null,
        slug: product.slug || null,
        gia_ban: hasGia ? parseFloat(product.gia_ban) : 0,
        is_gia_lien_he: product.is_gia_lien_he !== undefined ? Boolean(product.is_gia_lien_he) : !hasGia,
        loai_san_pham: isSanPham ? 'san_pham' : 'phu_tung',
        quantity: qty,
      })
    }
    persist()
    return true
  }

  function updateQuantity(keyOrCode, newQuantity, modelMay = null) {
    const idx = findItemIndex(keyOrCode, modelMay)
    const item = idx !== -1 ? items.value[idx] : null
    if (item) {
      mutationSeq++
      const qty = parseInt(newQuantity, 10) || 0
      if (qty <= 0) {
        removeItem(getCartItemKey(item))
      } else {
        item.quantity = Math.min(qty, 9999)
        persist()
      }
    }
  }

  function removeItem(keyOrCode, modelMay = null) {
    const idx = findItemIndex(keyOrCode, modelMay)
    if (idx !== -1) {
      mutationSeq++
      items.value.splice(idx, 1)
      persist()
    }
  }

  /**
   * Xóa hàng loạt nhiều item key/mã trong 1 lần ghi localStorage & 1 lần sync cloud (O(N), không storm API)
   * @param {String[]} keysOrCodes
   */
  function removeItems(keysOrCodes) {
    if (!Array.isArray(keysOrCodes) || keysOrCodes.length === 0) return Promise.resolve()
    mutationSeq++
    const keySet = new Set(keysOrCodes)
    items.value = items.value.filter(i => !keySet.has(getCartItemKey(i)) && !keySet.has(i.ma_phu_tung))
    return persist({ syncCloud: true, immediate: true })
  }

  function clearCart() {
    mutationSeq++
    items.value = []
    return persist({ syncCloud: true, immediate: true })
  }

  function resetLocal() {
    mutationSeq++
    items.value = []
    persist({ syncCloud: false })
  }

  async function validateLocalCart() {
    if (items.value.length === 0) return

    if (localStorage.getItem('auth_token')) {
      return fetchFromCloud()
    }

    const seqBefore = mutationSeq
    try {
      const res = await axiosClient.post('/public/cart/validate', {
        cart_data: items.value.slice(0, MAX_CART_ITEMS),
      })
      if (mutationSeq !== seqBefore || !Array.isArray(res?.cart_data)) return
      if (res.cart_data.length !== items.value.length) {
        items.value = res.cart_data.slice(0, MAX_CART_ITEMS)
        persist({ syncCloud: false })
      }
    } catch (error) {
      console.error('Lỗi kiểm tra giỏ hàng', error)
    }
  }

  return {
    items,
    totalItems,
    totalQuantity,
    addItem,
    updateQuantity,
    removeItem,
    removeItems,
    clearCart,
    resetLocal,
    fetchFromCloud,
    validateLocalCart,
  }
})
