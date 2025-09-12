# Widerrufsrecht Button - Licensing API

A production-ready licensing API service for the Widerrufsrecht Button WordPress plugin. Built with PHP 8.2, Slim Framework 4, and Doctrine DBAL.

## Features

- **License Management**: Create, verify, activate, and revoke license keys
- **Plan Support**: Single, 5-domain, Unlimited, and Developer plans
- **Domain Validation**: Smart dev domain detection and exclusion
- **Webhook Integration**: HMAC-signed webhooks for real-time updates
- **API Security**: Bearer token authentication with scoped permissions
- **Rate Limiting**: Configurable rate limits per API key and IP
- **High Performance**: Docker-optimized with nginx, PHP-FPM, and MariaDB
- **Production Ready**: Comprehensive logging, monitoring, and error handling

## Quick Start

### 1. Environment Setup

```bash
# Clone and navigate to API directory
cd api/

# Copy environment file
cp .env.example .env

# Generate random secrets (64 characters each)
# Update JWT_SECRET and WEBHOOK_SHARED_SECRET in .env
```

### 2. Start Services

```bash
# Start Docker containers
make up

# Install dependencies
make install

# Run database migrations
make migrate

# Seed API keys
make seed
```

### 3. Verify Installation

```bash
# Check health endpoint
curl http://localhost:8080/health

# Expected response:
{
  "status": "healthy",
  "timestamp": "2023-12-01T10:00:00+00:00",
  "service": "widerruf-licensing-api"
}
```

## API Endpoints

### Authentication

All endpoints (except `/health` and webhooks) require Bearer token authentication:

```bash
Authorization: Bearer YOUR_API_KEY_HERE
```

### License Operations

#### Create License
```bash
POST /v1/licenses
Content-Type: application/json
Authorization: Bearer SALES_API_KEY

{
  "plan": "single",
  "customer_email": "customer@example.com",
  "duration_months": 12,
  "order_id": "WC-12345",
  "item_id": "67890",
  "sku": "WR-STARTER",
  "auto_renew": true
}
```

Response:
```json
{
  "license_key": "ABCD-1234-EFGH-5678",
  "expiry": "2024-12-01T10:00:00+00:00",
  "portal_url": "https://api.widerrufsrecht.eu/portal/ABCD-1234-EFGH-5678/token123",
  "status": "active",
  "plan": "single"
}
```

#### Verify License
```bash
POST /v1/licenses/verify
Content-Type: application/json
Authorization: Bearer CLIENT_API_KEY

{
  "key": "ABCD-1234-EFGH-5678",
  "domain": "example.com",
  "count_dev": false
}
```

Response:
```json
{
  "valid": true,
  "status": "active",
  "plan": "single",
  "domains_used": 1,
  "domains_allowed": 1,
  "expiry": "2024-12-01T10:00:00+00:00",
  "auto_renew": true
}
```

#### Activate Domain
```bash
POST /v1/licenses/activate
Content-Type: application/json
Authorization: Bearer CLIENT_API_KEY

{
  "key": "ABCD-1234-EFGH-5678",
  "domain": "example.com"
}
```

#### Revoke License
```bash
POST /v1/licenses/revoke
Content-Type: application/json
Authorization: Bearer SALES_API_KEY

{
  "license_key": "ABCD-1234-EFGH-5678",
  "reason": "refund"
}
```

#### Get License Details
```bash
GET /v1/licenses/ABCD-1234-EFGH-5678
Authorization: Bearer SALES_API_KEY
```

### Webhooks

Webhooks are sent with HMAC SHA256 signatures in the `X-Widerruf-Signature` header.

```bash
POST /v1/webhooks
Content-Type: application/json
X-Widerruf-Signature: sha256=computed_signature

{
  "event": "license.updated",
  "timestamp": "2023-12-01T10:00:00+00:00",
  "data": {
    "license_key": "ABCD-1234-EFGH-5678",
    "status": "active",
    "expires_at": "2024-12-01T10:00:00+00:00"
  }
}
```

## WordPress Plugin Configuration

After running `make seed`, configure your WordPress plugin:

1. Go to **WooCommerce → Widerrufsrecht Button → License**
2. Set the following values:

```
Client API Key: [CLIENT_TOKEN_FROM_SEED_OUTPUT]
Sales API Key: [SALES_TOKEN_FROM_SEED_OUTPUT]  
Sales API Base URL: https://api.widerrufsrecht.eu
Webhook Secret: [WEBHOOK_SHARED_SECRET_FROM_ENV]
```

## Domain Rules

### Development Domains

Development domains are automatically excluded from license limits when `ALLOW_DEV_DOMAINS=true`:

- `localhost`, `127.0.0.1`
- `*.local`, `*.test`, `*.invalid`, `*.internal`
- `*.staging.*`, `*.dev.*`
- Any subdomain containing `.staging.` or `.dev.`

### License Plans

| Plan | Domains | Price Example |
|------|---------|---------------|
| Single | 1 | €49.90 |
| Business | 5 | €89.00 |
| Unlimited | ∞ | €299.00 |
| Developer | ∞ | Internal only |

## Development

### Commands

```bash
# Development workflow
make up              # Start containers
make logs            # View logs
make shell           # Enter PHP container
make test            # Run tests
make lint            # Check code style
make fix             # Fix code style
make psalm           # Static analysis

# Database
make migrate         # Run migrations
make seed            # Seed data
make reset           # Reset database
make db              # Connect to database

# Cleanup
make down            # Stop containers
make clean           # Clean up resources
```

### Testing

```bash
# Run all tests
make test

# Run specific test suites
make test-unit       # Unit tests only
make test-feature    # Feature tests only

# Run with coverage
vendor/bin/pest --coverage
```

### Code Quality

The project uses:

- **PHP-CS-Fixer**: PSR-12 + custom rules
- **Psalm**: Level 6 static analysis
- **Pest**: Modern PHP testing

```bash
# Check code quality
make lint psalm

# Fix issues
make fix
```

## Deployment

### Production Deployment

1. **Server Setup**
   ```bash
   # Install Docker and docker-compose on your server
   curl -fsSL https://get.docker.com -o get-docker.sh
   sh get-docker.sh
   ```

2. **SSL Certificate (Let's Encrypt)**
   ```bash
   # Install certbot
   apt install certbot python3-certbot-nginx
   
   # Get certificate
   certbot --nginx -d api.widerrufsrecht.eu
   ```

3. **Nginx Reverse Proxy**
   ```nginx
   server {
       listen 443 ssl;
       server_name api.widerrufsrecht.eu;
       
       ssl_certificate /etc/letsencrypt/live/api.widerrufsrecht.eu/fullchain.pem;
       ssl_certificate_key /etc/letsencrypt/live/api.widerrufsrecht.eu/privkey.pem;
       
       location / {
           proxy_pass http://localhost:8080;
           proxy_set_header Host $host;
           proxy_set_header X-Real-IP $remote_addr;
           proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
           proxy_set_header X-Forwarded-Proto $scheme;
       }
   }
   ```

4. **Environment Configuration**
   ```bash
   # Production environment
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.widerrufsrecht.eu
   
   # Generate strong secrets
   JWT_SECRET=$(openssl rand -hex 32)
   WEBHOOK_SHARED_SECRET=$(openssl rand -hex 32)
   
   # Database credentials
   DB_PASSWORD=$(openssl rand -hex 16)
   ```

5. **Deploy Application**
   ```bash
   # Clone repository
   git clone your-repo.git
   cd api/
   
   # Set up environment
   cp .env.example .env
   # Edit .env with production values
   
   # Start services
   make up
   make migrate
   make seed
   ```

### Health Monitoring

Monitor these endpoints:

- **Health Check**: `GET /health`
- **Logs**: `docker-compose logs -f`
- **Database**: Connection and query performance
- **Rate Limits**: Monitor `X-RateLimit-*` headers

### Backup Strategy

1. **Database Backups**
   ```bash
   # Daily backup
   docker-compose exec db mysqldump -u widerruf -p widerruf > backup_$(date +%Y%m%d).sql
   ```

2. **Log Rotation**
   ```bash
   # Logs are automatically rotated (30 days retention)
   # Check storage/logs/ directory
   ```

## Security

### API Security

- **Bearer Token Authentication**: SHA256 hashed API keys
- **Rate Limiting**: Configurable limits per API key/IP
- **HMAC Webhooks**: SHA256 signature verification
- **Input Validation**: Strict type checking and sanitization
- **SQL Injection Protection**: Parameterized queries only

### Network Security

- **HTTPS Only**: TLS 1.2+ required in production
- **CORS**: Configurable allowed origins
- **Security Headers**: X-Frame-Options, CSP, etc.
- **Request Size Limits**: Prevent DoS attacks

### Monitoring

- **Structured Logging**: JSON logs with request IDs
- **Error Tracking**: All exceptions logged with context
- **Audit Trail**: All license operations logged
- **Performance Metrics**: Response times and query counts

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   ```bash
   # Check database container
   docker-compose ps db
   
   # Check connection
   make db
   ```

2. **API Key Authentication Failed**
   ```bash
   # Verify API key in database
   make db
   SELECT name, type, scopes FROM api_keys;
   
   # Check token format (should be 64 chars)
   echo "TOKEN_HERE" | wc -c
   ```

3. **Webhook Signature Invalid**
   ```bash
   # Verify webhook secret matches
   echo $WEBHOOK_SHARED_SECRET
   
   # Test signature generation
   echo -n 'payload' | openssl dgst -sha256 -hmac 'your-secret'
   ```

4. **Rate Limit Exceeded**
   ```bash
   # Check rate limit table
   SELECT identifier, COUNT(*) FROM rate_limits 
   WHERE created_at >= NOW() - INTERVAL 1 MINUTE 
   GROUP BY identifier;
   ```

### Debug Mode

Enable debug mode for development:

```bash
# .env
APP_DEBUG=true
LOG_LEVEL=DEBUG

# Restart containers
make down up
```

## Support

For technical support:

1. Check the logs: `make logs`
2. Review the [troubleshooting guide](#troubleshooting)
3. Create an issue with:
   - API endpoint and request details
   - Error messages and logs
   - Environment information

## License

This project is licensed under the MIT License.