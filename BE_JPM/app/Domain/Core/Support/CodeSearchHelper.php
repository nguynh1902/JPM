<?php

namespace App\Domain\Core\Support;

/**
 * Chuẩn hóa mã phụ tùng / sản phẩm / model khi tìm kiếm:
 * Bỏ qua khác biệt về dấu gạch (-), khoảng trắng, dấu chấm (.), gạch dưới (_), gạch chéo (/).
 * Hỗ trợ đồng nhất cả MySQL và SQLite.
 */
class CodeSearchHelper
{
    private const SEPARATORS = ['-', ' ', '.', '_', '/', '\\', ','];

    public static function stripSeparators(?string $value): string
    {
        return str_replace(self::SEPARATORS, '', trim((string) $value));
    }

    public static function sqlStrippedExpr(string $column): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $column)) {
            throw new \InvalidArgumentException('Invalid SQL column identifier.');
        }
        return "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$column}, '-', ''), ' ', ''), '.', ''), '_', ''), '/', ''))";
    }

    /**
     * Áp dụng điều kiện OR LIKE theo cả chuỗi gốc và chuỗi đã bỏ ký tự ngăn cách mã.
     */
    public static function orWhereCodeLike($query, string $column, string $keyword): void
    {
        $trimmed = trim($keyword);
        if ($trimmed === '') {
            return;
        }

        $query->orWhere($column, 'like', "%{$trimmed}%");

        $clean = mb_strtoupper(self::stripSeparators($trimmed), 'UTF-8');
        if ($clean !== '') {
            $query->orWhereRaw(self::sqlStrippedExpr($column) . ' LIKE ?', ["%{$clean}%"]);
        }
    }

    /**
     * Áp dụng điều kiện WHERE / OR WHERE khớp chính xác (không phân biệt hoa thường & dấu ngăn cách).
     */
    public static function whereCodeEquals($query, string $column, string $code, bool $or = false): void
    {
        $clean = mb_strtoupper(self::stripSeparators($code), 'UTF-8');
        if ($clean === '') {
            return;
        }

        $method = $or ? 'orWhereRaw' : 'whereRaw';
        $query->{$method}(self::sqlStrippedExpr($column) . ' = ?', [$clean]);
    }
}
