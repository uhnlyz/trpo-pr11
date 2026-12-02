# Практическая работа № 11 — PHP MVC интернет-магазин

## Результат
Каталог четырёх товаров из ПР 9, корзина, оформление заказа, серверная валидация и JSON-хранилище.
Итоговая архитектура с namespace, автозагрузкой, CSRF, экранированием, едиными render и обработкой ошибок.

## Запуск
PHP 8.1+. Из корня: `php -S localhost:8000 -t public`, открыть http://localhost:8000. Тесты: `php tests/check.php`. Синтаксис проверяет GitHub Actions.

## Данные и структура
Исходные файлы задания в dataset; данные ПР 7 сохранены для главной и маршрутов. В dataset ПР 9 товары не имеют категории и остатка: категория назначается по типу товара в repository, неизвестный остаток не выдумывается. Сценарии catalog_cases ПР 8 больше не применяются к четырём товарам.
public/index.php → Router → Controller → Repository/Service → render → views/layout.php. Модели не зависят от HTTP; представления не читают файлы; autoload сопоставляет App с каталогами src.

## Маршруты
GET /, /about, /catalog?category=1&sort=price, /product?id=1; /missing и неизвестный адрес возвращают 404.
GET /cart; POST /cart/add, /cart/update, /cart/remove; после POST redirect.
GET /checkout → POST /checkout → валидация → OrderData → JSON → очистка корзины → redirect /order-success?id=ID. При ошибке — redirect на форму со старыми значениями. Самовывоз не требует адреса (согласно order_cases.json); курьер требует.
POST требует CSRF-токен из формы. Чек-лист мест реализации — docs/architecture-checklist.csv. tests/check.php читает route_tests.csv и проверяет регистрацию маршрутов; HTTP-статусы проверить отдельно через браузер/curl с cookie и токеном.

## Проверка
`php tests/check.php` использует cart_scenarios.json и order_cases.json, security_cases.json и route_tests.csv. Проверить главную, неизвестный адрес, фильтр, карточку неизвестного id, пустую корзину, неверное количество, отдельную сессию, пустую форму, неверный email, неизвестную доставку, корректное оформление. Результаты CI доступны на вкладке Actions; браузерная проверка не заявлена как выполненная.
## Ограничения
Учебное приложение без оплаты и полноценной авторизации. Заказы хранятся локально в data/orders.json, исключённом из Git; JSON не заменяет БД.
