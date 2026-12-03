# syntax=docker/dockerfile:1.7
FROM node:22-alpine AS frontend_build

WORKDIR /app

COPY FE_JPM/package*.json ./
RUN npm ci

COPY FE_JPM/ .
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}
RUN npm run build

FROM nginx:1.27-alpine

RUN rm -f /etc/nginx/conf.d/default.conf && mkdir -p /etc/nginx/snippets
COPY docker/nginx/laravel-php.conf /etc/nginx/snippets/laravel-php.conf
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=frontend_build /app/dist /usr/share/nginx/html

EXPOSE 80
