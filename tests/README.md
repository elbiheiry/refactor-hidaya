# API Test Suite Documentation

## Overview
This test suite provides comprehensive coverage for all APIs in the Hidaya application, ensuring nothing fails during development and deployment.

## Test Coverage

### Total Test Files: 15
- **UserAuthenticationTest**: User registration, login, logout, OTP, social login
- **UserProfileTest**: Profile management, password changes, language preferences
- **UserSocialTest**: Friend requests, blocking, reporting, favorites
- **QuranTest**: Chapters, verses, recitations, favorites, progress tracking
- **AthkarTest**: Athkar categories and favorites
- **DuaTest**: Dua categories and favorites
- **MusicTest**: Music albums and song management
- **RadioTest**: Radio streams, stations, playlists
- **ReelTest**: Reels management, comments, likes, reports
- **GroupTest**: Group creation, management, members
- **QuizTest**: Quizzes, questions, answers, leaderboards
- **SubscriptionTest**: Plan management and purchases
- **CommonTest**: Settings, FAQ, pages, search, bookmarks
- **LocationTest**: Countries, regions, cities
- **VideoTest**: Video listing and filtering

## Prerequisites

1. **Install Dependencies**
   ```bash
   composer install
   ```

2. **Install Laravel Passport**
   ```bash
   php artisan passport:install
   ```

3. **Configure Test Database**
   The test suite uses an in-memory SQLite database by default (configured in phpunit.xml).
   No additional configuration needed!

## Running Tests

### Run All Tests
```bash
php artisan test
```

Or using PHPUnit directly:
```bash
vendor/bin/phpunit
```

### Run Specific Test File
```bash
php artisan test --filter UserAuthenticationTest
```

### Run Specific Test Method
```bash
php artisan test --filter test_user_can_login_with_valid_credentials
```

### Quran Ayah Search Regression Tests

```powershell
php vendor\bin\phpunit --do-not-cache-result tests\Feature\QuranVerseSearchTest.php tests\Unit\QuranArabicSearchNormalizationTest.php
```

These tests use an isolated in-memory SQLite schema, not the shared MySQL database
or the full-text migrations. They cover complete normalized Arabic word matches inside ayahs
for queries of up to three characters (excluding spaces and Quranic marks), including `الم`,
`الر`, and `إله`, and exact-first ordering for longer queries such as `المص`. They also cover complete
phrases ahead of substring or separated-token matches (including `مع الله` and `من قبل`),
pagination, and hamza-on-yeh searches against vocalized ayah text. The three-character
exact-match rule applies to `VERSE` search, not chapter or topic searches.
Surah search ranks exact names such as `ق` and `ص` before partial matches.
The suite also covers legacy standalone-hamza indexes and Uthmani hamza-on-line
spellings for `أفرأيت` and `وأفئدتهم`.
The suite also verifies that a dashboard keyword such as `طغى` returns its associated
ayah through `TOPIC` / `KEYWORD`, including after an initially empty cached search.
Dashboard keywords are not included in `VERSE` / `AYAH` text searches.
Arabic topic keywords and descriptions are matched after removing Quranic marks.
Topic search returns complete keyword matches before partial matches. Results remain
chapter-grouped, so a chapter with both kinds of match appears in both groups.
For Arabic `VERSE` searches, clients may send `"include_suggestions": true` to
receive a separate `suggestions` array when there are no results. Suggestions
are single-word, one-edit alternatives for queries of 4–40 normalized characters;
Arabic queries of three or fewer characters still return whole-word matches only.
Normalized short-ayah, topic, and suggestion data is cached after checking a
fingerprint of the current source rows, including direct database changes.
The Quran query, result-ranking, and Arabic matching methods are organized under
`app/Services/Concerns`; the public search entry point remains `CommonSearchService`.

### Run Tests with Coverage
```bash
php artisan test --coverage
```

### Run Tests in Parallel (Faster)
```bash
php artisan test --parallel
```

## Test Structure

### Base Test Class (`tests/TestCase.php`)
Provides helper methods for all tests:

- `authenticateUser()` - Creates and authenticates a test user
- `createGuestUser()` - Creates a guest user for testing
- `getAuthHeaders()` - Returns headers with Bearer token
- `getHeaders()` - Returns headers without authentication
- `assertApiSuccess()` - Assert successful API response
- `assertApiError()` - Assert API error response

### Example Test Usage

```php
public function test_user_can_update_profile()
{
    // Authenticate a test user
    $this->authenticateUser();

    // Make API request with authentication
    $response = $this->postJson('/api/update_profile', [
        'name' => 'Updated Name',
    ], $this->getAuthHeaders());

    // Assert response is successful
    $response->assertStatus(200);
    
    // Assert database was updated
    $this->assertDatabaseHas('users', [
        'id' => $this->testUser->id,
        'name' => 'Updated Name',
    ]);
}
```

## Test Categories

### 1. Authentication Tests
- User registration with validation
- Login with valid/invalid credentials
- Social login (Facebook, Google, Apple)
- Guest login
- OTP verification
- Password reset
- Logout

### 2. User Profile Tests
- Get profile information
- Update profile fields
- Change password
- Delete account
- Update language preference
- Update phone number
- Profile visibility settings
- Notification permissions

### 3. Social Features Tests
- Send/accept/decline friend requests
- Block/unblock users
- Check block status
- Report users
- Mark friends as favorites
- Sync contacts
- Get friends and blocked users lists

### 4. Quran Tests
- List chapters (Surahs)
- Get verses (Ayahs)
- Reciter management
- Interactive verses
- Favorite verses and chapters
- Progress tracking
- Pronunciation accuracy
- Audio search (Shazam)

### 5. Content Tests
- Athkar categories and subcategories
- Dua categories and supplications
- Music albums and songs
- Radio streams and stations
- Videos listing and filtering
- Reels management

### 6. Interactive Features Tests
- Reels (add, delete, like, comment, report)
- Groups (create, edit, members, search)
- Quiz (questions, answers, leaderboard)
- Comments and reactions

### 7. System Tests
- Subscription plans and purchases
- Location data (countries, regions, cities)
- App settings and configuration
- FAQ and pages
- Contact form
- Global search
- Bookmarks

## Continuous Integration

### GitHub Actions Example
```yaml
name: Tests

on: [push, pull_request]

jobs:
  tests:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
      - name: Install Dependencies
        run: composer install
      - name: Run Tests
        run: php artisan test
```

## Troubleshooting

### Common Issues

1. **Database Errors**
   - Ensure migrations are up to date
   - Check database configuration in phpunit.xml

2. **Passport Errors**
   - Run `php artisan passport:install` before testing
   - Ensure encryption keys are generated

3. **Failed Authentication Tests**
   - Check User model configuration
   - Verify HasApiTokens trait is used
   - Ensure password hashing is correct

4. **Memory Errors**
   - Increase PHP memory limit: `php -d memory_limit=512M artisan test`

## Best Practices

1. **Keep Tests Independent**
   - Each test should be able to run independently
   - Use RefreshDatabase trait to reset database

2. **Use Descriptive Test Names**
   - test_user_can_login_with_valid_credentials
   - test_user_cannot_login_with_invalid_credentials

3. **Test Both Success and Failure Cases**
   - Test valid input (should succeed)
   - Test invalid input (should fail with proper error)
   - Test missing required fields
   - Test unauthorized access

4. **Mock External Services**
   - Mock payment gateways
   - Mock SMS services
   - Mock email services
   - Mock third-party APIs

## Coverage Goals

- **Minimum Coverage**: 80%
- **Target Coverage**: 90%+
- **Critical Paths**: 100% (authentication, payments)

## Maintaining Tests

### When Adding New APIs
1. Create appropriate test file or add to existing
2. Test all endpoints (GET, POST, PUT, DELETE)
3. Test authentication requirements
4. Test validation rules
5. Test success and error responses
6. Update this documentation

### When Modifying APIs
1. Update corresponding test cases
2. Add new test cases for new features
3. Ensure backward compatibility tests pass
4. Run full test suite before deploying

## Performance

- Tests typically run in **2-5 minutes** for full suite
- Individual test files run in **seconds**
- Use parallel testing for faster CI/CD pipelines

## Support

For issues or questions about the test suite:
1. Check test output for detailed error messages
2. Review the test code for examples
3. Check Laravel testing documentation
4. Review API documentation in `ALL_APIS_DOCUMENTED.md`

## Quick Commands Reference

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/UserAuthenticationTest.php

# Run with coverage
php artisan test --coverage

# Run parallel (fast)
php artisan test --parallel

# Run and stop on first failure
php artisan test --stop-on-failure

# Run with verbose output
php artisan test --verbose

# Generate HTML coverage report
vendor/bin/phpunit --coverage-html coverage

# Run only tests from specific group
php artisan test --group=auth
```

## Test Statistics

- **Total Endpoints Covered**: 110+
- **Authentication Tests**: 9 tests
- **User Management Tests**: 21 tests
- **Content Tests**: 35+ tests
- **Social Features Tests**: 15+ tests
- **System Tests**: 20+ tests

---

**Last Updated**: January 2026
**Laravel Version**: 8.x+
**PHPUnit Version**: 9.x+
