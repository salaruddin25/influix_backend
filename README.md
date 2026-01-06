# Influix API

A PHP REST API for the Influix platform connecting brands with creators.

## Setup Instructions

### 1. Database Setup
1. Start XAMPP and ensure MySQL is running
2. Open phpMyAdmin (http://localhost/phpmyadmin)
3. Create a new database named `influix_db`
4. Import the `database_schema.sql` file to create all tables

### 2. API Configuration
1. Update `config.php` with your database credentials if different from default
2. Change the `JWT_SECRET` for production use

### 3. API Endpoints

All endpoints expect form data (multipart/form-data) and return JSON responses.

#### Authentication
- `POST /influix_api/auth/register` - Register new user
- `POST /influix_api/auth/login` - Login user
- `POST /influix_api/auth/logout` - Logout user (requires auth)
- `GET /influix_api/auth/profile` - Get user profile (requires auth)
- `PUT /influix_api/auth/profile` - Update user profile (requires auth)

#### Campaigns
- `GET /influix_api/campaigns/list` - List campaigns (brands see their campaigns, creators see available campaigns)
- `POST /influix_api/campaigns/create` - Create new campaign (brands only)
- `GET /influix_api/campaigns/{id}` - Get campaign details
- `POST /influix_api/campaigns/{id}/apply` - Apply to campaign (creators only)

#### Applications
- `GET /influix_api/applications/list` - List applications (brands see applications to their campaigns, creators see their applications)

#### Invitations
- `GET /influix_api/invitations/list` - List invitations
- `POST /influix_api/invitations/send` - Send invitation to creator (brands only)

#### Creators
- `GET /influix_api/creators/discover` - Discover creators (brands only)
- `GET /influix_api/creators/{id}` - Get creator profile (brands only)

### 4. Authentication

Include the Authorization header with Bearer token:
```
Authorization: Bearer your_session_token
```

### 5. Testing

You can test the API using tools like Postman or curl:

```bash
# Register a brand
curl -X POST http://localhost/influix_api/auth/register \
  -F "role=brand" \
  -F "full_name=Test Brand" \
  -F "email=test@brand.com" \
  -F "password=password123" \
  -F "confirm_password=password123"
```

### 6. Data Formats

#### User Registration
```json
{
  "role": "brand|creator",
  "full_name": "string",
  "email": "string",
  "password": "string",
  "confirm_password": "string"
}
```

#### Campaign Creation
```json
{
  "name": "string",
  "brand_name": "string",
  "objective": "Awareness|Traffic|Sales",
  "description": "string",
  "product_description": "string",
  "platform": "instagram|youtube",
  "deliverables": "[{\"content_type\":\"post\",\"quantity\":1,\"duration\":\"\",\"is_ugc\":false}]",
  "start_date": "YYYY-MM-DD",
  "end_date": "YYYY-MM-DD",
  "application_close_date": "YYYY-MM-DD",
  "payout_per_creator": 5000,
  "slots": 10,
  "min_followers": 1000,
  "max_followers": 0,
  "location_req": "string",
  "language_req": "string",
  "content_brief": "string",
  "talking_points": "[\"point1\",\"point2\"]",
  "hashtags": "[\"#hashtag1\",\"#hashtag2\"]",
  "mentions": "[\"@username1\",\"@username2\"]",
  "dos": "[\"do1\",\"do2\"]",
  "donts": "[\"dont1\",\"dont2\"]",
  "app_store_link": "string",
  "play_store_link": "string",
  "website_link": "string",
  "visibility": "public|private"
}
```

### 7. Error Responses

All errors return JSON with an "error" field:
```json
{
  "error": "Error message"
}
```

### 8. Success Responses

Success responses include a "message" field and relevant data:
```json
{
  "message": "Success message",
  "data": {...}
}
```