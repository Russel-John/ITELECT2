# ITELECT2 Inventory API

Backend-only Laravel API for Postman testing. The system manages user accounts, inventory items, and stock-in / stock-out transactions. There is no Blade UI for the required workflows.

Base URL:

```text
http://127.0.0.1:8000/api
```

## Setup

1. Start Apache and MySQL in XAMPP.
2. Create the database:
   ```sql
   CREATE DATABASE itelect2_inventory;
   ```
3. Install dependencies and prepare Laravel:
   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate
   ```
4. Start the API server:
   ```powershell
   php artisan serve
   ```

## Response Format

Successful responses:

```json
{
  "status": "success",
  "status_code": 200,
  "message": "Request completed successfully.",
  "data": {}
}
```

Validation, authentication, authorization, and not-found errors use `"status": "error"` with the same `status_code` field.

## Postman Authentication Flow

Before using the system, create an account or login first. The API returns a Bearer token, and that token must be used on the next requests.

### 1. Register First Admin

```text
POST http://127.0.0.1:8000/api/register
```

Body -> raw -> JSON:

```json
{
  "name": "Admin User",
  "email": "admin@example.com",
  "password": "password123",
  "contact_number": "09171234567",
  "role": "admin"
}
```

Copy the value from:

```text
data.token
```

Example response:

```json
{
  "status": "success",
  "status_code": 201,
  "message": "Account registered successfully.",
  "data": {
    "account": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@example.com",
      "role": "admin"
    },
    "token": "PASTE_THIS_LONG_TOKEN",
    "token_type": "Bearer"
  }
}
```

Copy only the token value:

```text
PASTE_THIS_LONG_TOKEN
```

Do not copy the quotation marks.

### 2. Login

```text
POST http://127.0.0.1:8000/api/login
```

Body -> raw -> JSON:

```json
{
  "email": "admin@example.com",
  "password": "password123"
}
```

### 3. Use Token on Protected Requests

For all accounts, items, and transactions requests, use the token from `data.token`.

In Postman:

1. Open your next request, for example:
   ```text
   GET http://127.0.0.1:8000/api/me
   ```
2. Go to the **Authorization** tab.
3. Beside **Type**, choose:
   ```text
   Bearer Token
   ```
4. In the **Token** box, paste the copied token.
5. Click **Send**.

Postman will automatically send this header:

```text
Authorization: Bearer YOUR_TOKEN_HERE
```

You do not need to manually type `Bearer` if you use the Authorization tab.

### 4. Check Current User

```text
GET http://127.0.0.1:8000/api/me
```

Postman settings:

```text
Method: GET
Authorization: Bearer Token
Body: none
```

If it shows the admin account, the token is working.

### 5. Logout

```text
POST http://127.0.0.1:8000/api/logout
```

After logout, the old token can no longer access protected routes.

## Role Authorization

Available roles:

- `admin`
- `staff`
- `viewer`

Permissions:

| Action | admin | staff | viewer |
| --- | --- | --- | --- |
| View accounts | Yes | Yes | Yes |
| Create/delete accounts | Yes | No | No |
| Update accounts | Any account | Own account only | No |
| View items | Yes | Yes | Yes |
| Create/update items | Yes | Yes | No |
| Delete items | Yes | No | No |
| View transactions | Yes | Yes | Yes |
| Stock-in / stock-out | Yes | Yes | No |

Unauthorized role actions return `403 Forbidden`.

## Account Endpoints

All account endpoints require a Bearer token.

```text
GET    /accounts
POST   /accounts
GET    /accounts/{id}
PUT    /accounts/{id}
DELETE /accounts/{id}
```

Only `admin` can create or delete accounts. `admin` can update any account. `staff` can update only their own account. `viewer` cannot update accounts.

Create staff account:

```text
POST http://127.0.0.1:8000/api/accounts
```

```json
{
  "name": "Staff User",
  "email": "staff@example.com",
  "password": "password123",
  "contact_number": "09171234567",
  "role": "staff"
}
```

Create viewer account:

```json
{
  "name": "Viewer User",
  "email": "viewer@example.com",
  "password": "password123",
  "role": "viewer"
}
```

Admin update any account:

```text
PUT http://127.0.0.1:8000/api/accounts/2
```

```json
{
  "name": "Updated Staff User",
  "status": "active"
}
```

Staff update own account:

```text
PUT http://127.0.0.1:8000/api/accounts/2
```

Use the staff account's own Bearer token. Staff can update only these fields:

```text
name
email
password
contact_number
```

Example body:

```json
{
  "name": "Updated Staff User",
  "email": "updated-staff@example.com",
  "password": "newpassword123",
  "contact_number": "09170000001"
}
```

Staff cannot update another account. Staff also cannot change their own `role` or `status`.

Delete account:

```text
DELETE http://127.0.0.1:8000/api/accounts/2
```

## Item Endpoints

All item endpoints require a Bearer token.

```text
GET    /items
POST   /items
GET    /items/{id}
PUT    /items/{id}
DELETE /items/{id}
```

`admin` and `staff` can create and update items. Only `admin` can delete items.

Create item:

```text
POST http://127.0.0.1:8000/api/items
```

```json
{
  "name": "Bond Paper",
  "description": "Short bond paper",
  "quantity": 10,
  "unit": "ream"
}
```

Update item:

```text
PUT http://127.0.0.1:8000/api/items/1
```

```json
{
  "name": "Bond Paper",
  "description": "Updated description",
  "quantity": 20,
  "unit": "ream",
  "status": "active"
}
```

Delete item:

```text
DELETE http://127.0.0.1:8000/api/items/1
```

## Transaction Endpoints

All transaction endpoints require a Bearer token.

```text
GET  /transactions
POST /transactions/stock-in
POST /transactions/stock-out
```

`admin` and `staff` can perform stock-in and stock-out. `viewer` can only view transactions.

The transaction account is automatically taken from the logged-in token. Do not send `account_id`.

Stock in:

```text
POST http://127.0.0.1:8000/api/transactions/stock-in
```

```json
{
  "item_id": 1,
  "quantity": 10,
  "remarks": "Initial delivery"
}
```

Stock out:

```text
POST http://127.0.0.1:8000/api/transactions/stock-out
```

```json
{
  "item_id": 1,
  "quantity": 3,
  "remarks": "Released to office"
}
```

Get transactions:

```text
GET http://127.0.0.1:8000/api/transactions
```

Stock-out cannot reduce item quantity below zero.

## Quick Postman Demo Order

Use this order for testing:

1. Register admin:
   ```text
   POST http://127.0.0.1:8000/api/register
   ```
2. Copy `data.token` from the response.
3. Open `GET /me`, go to **Authorization**, choose **Bearer Token**, and paste the token.
4. Check login:
   ```text
   GET http://127.0.0.1:8000/api/me
   ```
5. Create item:
   ```text
   POST http://127.0.0.1:8000/api/items
   ```
6. View items:
   ```text
   GET http://127.0.0.1:8000/api/items
   ```
7. Stock-in to add quantity:
   ```text
   POST http://127.0.0.1:8000/api/transactions/stock-in
   ```
8. Stock-out to subtract quantity:
   ```text
   POST http://127.0.0.1:8000/api/transactions/stock-out
   ```
9. View transaction history:
   ```text
   GET http://127.0.0.1:8000/api/transactions
   ```
10. Create `staff` and `viewer` accounts using the admin token.
11. Login as staff and copy the staff token.
12. Use staff token on `PUT /accounts/{staff_id}`; it should update the staff's own profile.
13. Use staff token on `PUT /accounts/{viewer_id}`; it should return `403 Forbidden`.
14. Login as viewer and copy the viewer token.
15. Use viewer token on `GET /items`; it should work.
16. Use viewer token on `POST /items`; it should return `403 Forbidden`.
