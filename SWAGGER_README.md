# API Documentation with L5 Swagger

This project uses L5 Swagger (Swagger/OpenAPI) for API documentation.

## Accessing Documentation

The API documentation is available at:
```
http://your-domain.com/api/documentation
```

## Generating Documentation

To regenerate the API documentation after making changes to annotations:

```bash
php artisan l5-swagger:generate
```

## Adding Swagger Annotations

### Basic Endpoint Example

```php
/**
 * @OA\Get(
 *     path="/api/users",
 *     tags={"Users"},
 *     summary="Get list of users",
 *     description="Returns a paginated list of users",
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(
 *         name="page",
 *         in="query",
 *         description="Page number",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Successful operation",
 *         @OA\JsonContent(
 *             @OA\Property(property="status", type="string", example="true"),
 *             @OA\Property(property="message", type="string", example="Users fetched successfully"),
 *             @OA\Property(property="data", type="object",
 *                 @OA\Property(property="current_page", type="integer", example=1),
 *                 @OA\Property(property="data", type="array",
 *                     @OA\Items(
 *                         @OA\Property(property="id", type="integer", example=1),
 *                         @OA\Property(property="name", type="string", example="John Doe"),
 *                         @OA\Property(property="email", type="string", example="john@example.com")
 *                     )
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *         response=401,
 *         description="Unauthorized"
 *     )
 * )
 */
public function index(Request $request)
{
    // Your code here
}
```

### POST Endpoint with Request Body

```php
/**
 * @OA\Post(
 *     path="/api/users",
 *     tags={"Users"},
 *     summary="Create new user",
 *     security={{"bearerAuth":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name","email","password"},
 *             @OA\Property(property="name", type="string", example="John Doe"),
 *             @OA\Property(property="email", type="string", format="email", example="john@example.com"),
 *             @OA\Property(property="password", type="string", format="password", example="password123")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="User created successfully"
 *     )
 * )
 */
public function store(Request $request)
{
    // Your code here
}
```

### File Upload Example

```php
/**
 * @OA\Post(
 *     path="/api/upload",
 *     tags={"Media"},
 *     summary="Upload file",
 *     security={{"bearerAuth":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\MediaType(
 *             mediaType="multipart/form-data",
 *             @OA\Schema(
 *                 @OA\Property(
 *                     property="file",
 *                     type="string",
 *                     format="binary",
 *                     description="File to upload"
 *                 ),
 *                 @OA\Property(
 *                     property="type",
 *                     type="string",
 *                     enum={"image", "video", "audio"},
 *                     description="File type"
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="File uploaded successfully"
 *     )
 * )
 */
public function upload(Request $request)
{
    // Your code here
}
```

## Available Tags

The following tags are already defined in the ApiController:

- **Authentication** - User authentication endpoints
- **Users** - User management endpoints
- **Quran** - Quran chapters and verses
- **Music** - Islamic music and nasheed management
- **Dua** - Dua categories and supplications
- **Athkar** - Daily Athkar (remembrance)
- **Radio** - Islamic radio streams and playlists
- **Reels** - Short Islamic video content
- **Groups** - User groups and communities
- **Plans** - Subscription plans
- **Quiz** - Islamic knowledge quizzes
- **Common** - Common utilities and settings

## Configuration

The Swagger configuration is located at `config/l5-swagger.php`.

Key settings:
- **Title**: Hidaya API Documentation
- **Base Path**: Scans both `app` and `Modules` directories for annotations
- **Route**: `/api/documentation`

## Security

The API uses Bearer Token authentication. To test endpoints that require authentication:

1. Open the Swagger UI
2. Click the "Authorize" button
3. Enter your token in the format: `Bearer YOUR_TOKEN_HERE`
4. Click "Authorize" and "Close"

All subsequent requests will include the authentication header.

## Best Practices

1. **Always document your endpoints** - Add Swagger annotations to all public API methods
2. **Use appropriate tags** - Group related endpoints together
3. **Document all parameters** - Include type, required status, and example values
4. **Document responses** - Show example response structures for success and error cases
5. **Regenerate after changes** - Run `php artisan l5-swagger:generate` after modifying annotations

## Resources

- [L5 Swagger Documentation](https://github.com/DarkaOnLine/L5-Swagger)
- [OpenAPI Specification](https://swagger.io/specification/)
- [Swagger PHP](https://github.com/zircote/swagger-php)
