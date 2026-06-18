# Yandex Maps Reviews Parser

## Быстрый запуск через Docker

1. Скопировать env:

```bash
cp .env.example .env
```

2. В `.env` для docker указать:

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=secret
SESSION_DRIVER=database
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:8000,127.0.0.1,127.0.0.1:8000
SESSION_DOMAIN=
```

3. Запустить:

```bash
docker compose up --build
```

4. Открыть `http://localhost:8000`.

Seed-пользователь:

```text
email: test@example.com
password: password
```

## API

- `POST /login`
- `POST /logout`
- `GET /api/user`
- `GET /api/organization`
- `POST /api/organization`
- `POST /api/organization/refresh`
- `GET /api/reviews?page=1&per_page=50`

## Подход к парсингу Яндекс.Карт

Официального API для отзывов организаций у Яндекс.Карт нет, поэтому выбран подход через внутренние JSON endpoints, которые использует веб-интерфейс карт при динамической подгрузке карточки и отзывов.

Почему не headless browser:
- данные отзывов все равно приходят в JSON-запросах;
- HTTP-запросы в одном парсере проще читать и проверять в тестовом проекте.

Как работает парсер:
- валидирует домен Яндекса;
- скачивает HTML карточки;
- пытается достать oid/business id из query string, URL или встроенного JSON;
- запрашивает metadata организации;
- постранично запрашивает отзывы с limit=50, максимум до 600 отзывов;
- нормализует автора, дату, текст, оценку и сохраняет оригинальный JSON в raw_data.

## Что кэшируется в БД

В таблице `organizations` сохраняются ссылка, идентификатор Яндекса, название, рейтинг, количество отзывов, количество оценок, статус парсинга, ошибка и время последнего успешного парсинга.

В таблице `reviews` сохраняются отзывы: внешний id, автор, дата, текст, оценка и `raw_data`. Страница отзывов читает только БД и не ходит в Яндекс при пагинации.

## Обработанные ошибки

- неверная ссылка на Яндекс.Карты;
- организация недоступна или Яндекс вернул защиту;
- изменился формат внутреннего ответа;
- пустой ответ;
- сетевые ошибки;
- отсутствие сохраненной организации при refresh/reviews.
