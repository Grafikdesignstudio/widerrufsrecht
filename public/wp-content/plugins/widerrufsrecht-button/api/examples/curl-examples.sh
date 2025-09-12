#!/bin/bash

# Widerrufsrecht Licensing API - cURL Examples
# Make sure to replace API keys and URLs with your actual values

API_BASE="http://localhost:8080"
CLIENT_API_KEY="your_client_api_key_here"
SALES_API_KEY="your_sales_api_key_here"
WEBHOOK_SECRET="your_webhook_secret_here"

echo "=== Widerrufsrecht Licensing API Examples ==="
echo ""

# Health Check (no auth required)
echo "1. Health Check"
curl -X GET "${API_BASE}/health" \
  -H "Content-Type: application/json" | jq '.'
echo -e "\n"

# Create License (requires sales API key)
echo "2. Create License"
curl -X POST "${API_BASE}/v1/licenses" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${SALES_API_KEY}" \
  -d '{
    "plan": "single",
    "customer_email": "customer@example.com",
    "duration_months": 12,
    "order_id": "WC-12345",
    "item_id": "67890",
    "sku": "WR-STARTER",
    "auto_renew": true
  }' | jq '.'
echo -e "\n"

# Store the license key from above response for next examples
LICENSE_KEY="ABCD-1234-EFGH-5678"  # Replace with actual key from create response

# Verify License (requires client API key)
echo "3. Verify License"
curl -X POST "${API_BASE}/v1/licenses/verify" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${CLIENT_API_KEY}" \
  -d '{
    "key": "'${LICENSE_KEY}'",
    "domain": "example.com",
    "count_dev": false
  }' | jq '.'
echo -e "\n"

# Activate Domain (requires client API key)
echo "4. Activate Domain"
curl -X POST "${API_BASE}/v1/licenses/activate" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${CLIENT_API_KEY}" \
  -d '{
    "key": "'${LICENSE_KEY}'",
    "domain": "example.com"
  }' | jq '.'
echo -e "\n"

# Get License Details (requires sales API key)
echo "5. Get License Details"
curl -X GET "${API_BASE}/v1/licenses/${LICENSE_KEY}" \
  -H "Authorization: Bearer ${SALES_API_KEY}" | jq '.'
echo -e "\n"

# Test different domain types
echo "6. Verify with Development Domain"
curl -X POST "${API_BASE}/v1/licenses/verify" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${CLIENT_API_KEY}" \
  -d '{
    "key": "'${LICENSE_KEY}'",
    "domain": "localhost",
    "count_dev": false
  }' | jq '.'
echo -e "\n"

# Activate development domain
echo "7. Activate Development Domain"
curl -X POST "${API_BASE}/v1/licenses/activate" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${CLIENT_API_KEY}" \
  -d '{
    "key": "'${LICENSE_KEY}'",
    "domain": "localhost"
  }' | jq '.'
echo -e "\n"

# Test webhook (with HMAC signature)
echo "8. Send Test Webhook"
WEBHOOK_PAYLOAD='{
  "event": "license.updated",
  "timestamp": "'$(date -Iseconds)'",
  "data": {
    "license_key": "'${LICENSE_KEY}'",
    "status": "active",
    "expires_at": "2024-12-01T10:00:00+00:00"
  }
}'

# Generate HMAC signature
WEBHOOK_SIGNATURE="sha256=$(echo -n "$WEBHOOK_PAYLOAD" | openssl dgst -sha256 -hmac "$WEBHOOK_SECRET" -binary | xxd -p -c 256)"

curl -X POST "${API_BASE}/v1/webhooks" \
  -H "Content-Type: application/json" \
  -H "X-Widerruf-Signature: ${WEBHOOK_SIGNATURE}" \
  -d "$WEBHOOK_PAYLOAD" | jq '.'
echo -e "\n"

# Revoke License (requires sales API key)
echo "9. Revoke License"
curl -X POST "${API_BASE}/v1/licenses/revoke" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${SALES_API_KEY}" \
  -d '{
    "license_key": "'${LICENSE_KEY}'",
    "reason": "test_revocation"
  }' | jq '.'
echo -e "\n"

# Verify revoked license
echo "10. Verify Revoked License"
curl -X POST "${API_BASE}/v1/licenses/verify" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${CLIENT_API_KEY}" \
  -d '{
    "key": "'${LICENSE_KEY}'",
    "domain": "example.com",
    "count_dev": false
  }' | jq '.'
echo -e "\n"

# Test error cases
echo "11. Test Invalid API Key"
curl -X POST "${API_BASE}/v1/licenses/verify" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer invalid_api_key" \
  -d '{
    "key": "'${LICENSE_KEY}'",
    "domain": "example.com"
  }' | jq '.'
echo -e "\n"

echo "12. Test Invalid License Key Format"
curl -X POST "${API_BASE}/v1/licenses/verify" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${CLIENT_API_KEY}" \
  -d '{
    "key": "invalid-key",
    "domain": "example.com"
  }' | jq '.'
echo -e "\n"

echo "=== Examples completed ==="

# Example for different license plans
echo -e "\n=== Creating Different License Plans ==="

# Starter Plan
echo "Creating Starter License..."
curl -X POST "${API_BASE}/v1/licenses" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${SALES_API_KEY}" \
  -d '{
    "plan": "single",
    "customer_email": "starter@example.com",
    "duration_months": 12,
    "order_id": "WC-STARTER-001",
    "sku": "WR-STARTER",
    "auto_renew": true
  }' | jq '.license_key'

# Business Plan
echo "Creating Business License..."
curl -X POST "${API_BASE}/v1/licenses" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${SALES_API_KEY}" \
  -d '{
    "plan": "five",
    "customer_email": "business@example.com",
    "duration_months": 12,
    "order_id": "WC-BUSINESS-001",
    "sku": "WR-BUSINESS-5",
    "auto_renew": true
  }' | jq '.license_key'

# Unlimited Plan
echo "Creating Unlimited License..."
curl -X POST "${API_BASE}/v1/licenses" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${SALES_API_KEY}" \
  -d '{
    "plan": "unlimited",
    "customer_email": "unlimited@example.com",
    "duration_months": 12,
    "order_id": "WC-UNLIMITED-001",
    "sku": "WR-UNLIMITED",
    "auto_renew": true
  }' | jq '.license_key'

# Developer Plan
echo "Creating Developer License..."
curl -X POST "${API_BASE}/v1/licenses" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer ${SALES_API_KEY}" \
  -d '{
    "plan": "developer",
    "customer_email": "dev@example.com",
    "duration_months": 12,
    "order_id": "WC-DEV-001",
    "sku": "WR-DEV",
    "auto_renew": false
  }' | jq '.license_key'

echo -e "\n=== All examples completed! ==="