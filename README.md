# Тестовое задание "Создание REST API приложения"

## 🚀 Установка
### Клонируйте репозиторий:
```bash
git clone https://github.com/Unslslov/-REST-API-.git 
cd organization
```

### Установите зависимости:
```bash
composer install
```

### Настройте .env файл:
```bash
cp .env.example .env
php artisan key:generate
```

### Также придумайте свой APP_API_KEY и укажите его в .env файл:
```bash
APP_API_KEY=your-secret-api-key
```

### Выполните миграции и запустите сидер для заполнения бд тестовыми данными:
```bash
php artisan migrate
php artisan db:seed
```

### Запустите сервер:
```bash
php artisan serve
```

### Примеры запроса
```bash
# Все организации
GET "http://localhost:8000/api/organizations"

# Поиск по названию
GET "http://localhost:8000/api/organizations?api_key=your-secret-api-key&name=Sporer-Jast"

# Фильтр по виду деятельности
GET "http://localhost:8000/api/organizations?api_key=your-secret-api-key&activity_id=5"

# Фильтр по зданию
GET "http://localhost:8000/api/organizations?api_key=your-secret-api-key&building_id=10"

# Гео-фильтр (радиус 1km)
GET "http://localhost:8000/api/organizations?api_key=your-secret-api-key&lat=55.7558&lon=37.6176&radius=1000"

# Комбинированные фильтры
GET "http://localhost:8000/api/organizations?api_key=your-secret-api-key&activity_id=5&name=Sporer-Jast&per_page=20"

# Все здания
GET "http://localhost:8000/api/buildings?api_key=your-secret-api-key"

# Поиск по адресу
GET "http://localhost:8000/api/buildings?api_key=your-secret-api-key&address=ул. Ленина, 10, Москва"

# Фильтр по координатам
GET "http://localhost:8000/api/buildings?api_key=your-secret-api-key&latitude_min=55.7&latitude_max=55.8&longitude_min=37.5&longitude_max=37.7"

# Комбинированный фильтр
GET "http://localhost:8000/api/buildings?api_key=your-secret-api-key&address=ул. Ленина, 10, Москва&latitude_min=55.7&per_page=10"

# Иерархическое дерево деятельностей(по умолчанию)
GET "http://localhost:8000/api/activities?api_key=your-secret-api-key"

# Плоский список с уровнями деятельностей
GET "http://localhost:8000/api/activities?api_key=your-secret-api-key&flat=true"

# Организации в пределах bounding box
GET "http://localhost:8000/api/organizations/geo/bbox/55.7/37.5/55.8/37.7?api_key=your-secret-api-key"
```
