# Villa EBG - Legacy Booking System Modernization POC

## 📋 Project Overview

This project demonstrates a **microservices migration pattern** by extracting functionality from a monolithic PHP application into a modern Symfony-based microservice. It showcases the practical steps involved in modernizing legacy systems while maintaining operational continuity.

### Key Technologies
- **Legacy Monolith**: Vanilla PHP with MySQL
- **Microservice**: Symfony 6+ with Doctrine ORM
- **Containerization**: Docker & Docker Compose
- **Database**: MySQL 8.0 (separate databases for monolith and microservice)
- **API**: RESTful JSON API

---

## 🏗️ Architecture

### Before Modernization
```
┌─────────────────────────────────────┐
│     Monolithic PHP Application      │
│  ┌───────────────────────────────┐  │
│  │   Booking Logic (PHP)         │  │
│  │   Database Access (MySQL)     │  │
│  │   UI Rendering (HTML/CSS)     │  │
│  └───────────────────────────────┘  │
│              ↓                      │
│     ┌────────────────┐              │
│     │  MySQL (3306)  │              │
│     └────────────────┘              │
└─────────────────────────────────────┘
```

### After Modernization (Current State)
```
┌──────────────────────────────┐     ┌─────────────────────────────┐
│   Legacy PHP Application     │     │  Symfony Microservice       │
│   (Port 8080)                │────▶│  (Port 8001)                │
│                              │     │                             │
│  • Displays legacy bookings  │     │  • RESTful API              │
│  • Routes new bookings to    │     │  • Booking CRUD operations  │
│    microservice API          │     │  • JSON responses           │
│                              │     │  • Validation & error       │
│         ↓                    │     │    handling                 │
│  ┌──────────────┐            │     │         ↓                   │
│  │ Legacy MySQL │            │     │  ┌─────────────────┐        │
│  │   (3306)     │            │     │  │ Microservice DB │        │
│  └──────────────┘            │     │  │     (3307)      │        │
└──────────────────────────────┘     └─────────────────────────────┘
         ↑                                        ↑
         └────────────────────────────────────────┘
              All running in Docker containers
```

### Migration Pattern Benefits
- ✅ **Zero Downtime**: Legacy system continues operating
- ✅ **Gradual Migration**: New features route to microservice
- ✅ **Data Separation**: Independent databases allow independent scaling
- ✅ **Technology Flexibility**: Use modern frameworks for new code
- ✅ **Risk Mitigation**: Easy rollback if issues arise

---

## 🚀 Quick Start (Local Development)

### Prerequisites
- Docker Desktop installed
- Git
- 8GB RAM minimum
- Ports 8080, 8001, 3306, 3307 available

### Installation Steps

1. **Clone the repositories**
```bash
# Clone both projects
git clone <villa-ebg-repo-url>
git clone <bookings-microservice-repo-url>

# Ensure they're in the same parent directory:
# parent-folder/
#   ├── villa-ebg/
#   └── bookings-microservice/
```

2. **Start the services**
```bash
cd villa-ebg
docker-compose up -d
```

3. **Initialize the microservice database**
```bash
docker exec -it booking_microservice php bin/console doctrine:database:create
docker exec -it booking_microservice php bin/console doctrine:migrations:migrate --no-interaction
```

4. **Access the application**
- **Legacy Web Interface**: http://localhost:8080
- **Microservice API**: http://localhost:8001/api/bookings

### Verify Installation
```bash
# Check all containers are running
docker-compose ps

# Expected output: All services showing "Up" or "Up (healthy)"
```

---

## 📡 API Documentation

### Base URL
```
http://localhost:8001/api/bookings
```

### Endpoints

#### 1. List All Bookings
```http
GET /api/bookings
```

**Response (200 OK):**
```json
[
  {
    "id": 1,
    "customerName": "John Doe",
    "partySize": 4,
    "eventName": "Birthday Party",
    "bookingDate": "2024-12-15 18:00:00",
    "status": "confirmed"
  }
]
```

#### 2. Get Single Booking
```http
GET /api/bookings/{id}
```

**Response (200 OK):**
```json
{
  "id": 1,
  "customerName": "John Doe",
  "partySize": 4,
  "eventName": "Birthday Party",
  "bookingDate": "2024-12-15 18:00:00",
  "status": "confirmed"
}
```

**Response (404 Not Found):**
```json
{
  "error": "Booking not found"
}
```

#### 3. Create Booking
```http
POST /api/bookings
Content-Type: application/json
```

**Request Body:**
```json
{
  "customerName": "Jane Smith",
  "partySize": 6,
  "eventName": "Corporate Event",
  "bookingDate": "2024-12-20 19:00:00",
  "status": "pending"
}
```

**Response (201 Created):**
```json
{
  "id": 2,
  "message": "Booking created successfully"
}
```

**Response (400 Bad Request):**
```json
{
  "errors": {
    "customerName": "This value should not be blank.",
    "partySize": "This value should be positive."
  }
}
```

#### 4. Update Booking
```http
PUT /api/bookings/{id}
Content-Type: application/json
```

**Request Body:**
```json
{
  "status": "confirmed"
}
```

**Response (200 OK):**
```json
{
  "message": "Booking updated successfully"
}
```

#### 5. Delete Booking
```http
DELETE /api/bookings/{id}
```

**Response (200 OK):**
```json
{
  "message": "Booking deleted successfully"
}
```

### Testing with cURL

```bash
# List all bookings
curl http://localhost:8001/api/bookings

# Create a booking
curl -X POST http://localhost:8001/api/bookings \
  -H "Content-Type: application/json" \
  -d '{
    "customerName": "Test User",
    "partySize": 3,
    "eventName": "Test Event",
    "bookingDate": "2024-12-25 20:00:00",
    "status": "pending"
  }'

# Update a booking
curl -X PUT http://localhost:8001/api/bookings/1 \
  -H "Content-Type: application/json" \
  -d '{"status": "confirmed"}'

# Delete a booking
curl -X DELETE http://localhost:8001/api/bookings/1
```

---

## 🗂️ Project Structure

### Villa EBG (Legacy Monolith)
```
villa-ebg/
├── docker-compose.yml          # Orchestrates all services
├── nginx-microservice.conf     # Nginx config for Symfony
├── init.sql                    # Legacy database schema + seed data
└── public/
    ├── Dockerfile              # Legacy app container
    ├── index.php               # Main application (routes to microservice)
    ├── assets/
    └── styles/
```

### Bookings Microservice
```
bookings-microservice/
├── bin/
│   └── console                 # Symfony console
├── config/
│   ├── packages/              # Symfony configuration
│   └── routes.yaml            # API routes
├── migrations/                # Database migrations
├── public/
│   └── index.php              # Entry point
├── src/
│   ├── Controller/
│   │   └── BookingApiController.php  # REST API endpoints
│   ├── Entity/
│   │   └── Booking.php        # Doctrine entity
│   └── Repository/
│       └── BookingRepository.php
├── Dockerfile                 # Microservice container
├── composer.json              # PHP dependencies
└── .env                       # Environment configuration
```

---

## 🔄 Migration Strategy

### Phase 1: Foundation (Completed) ✅
- Set up Symfony microservice
- Create RESTful API
- Dockerize both applications
- Establish database separation

### Phase 2: Integration (Completed) ✅
- Route new bookings through microservice API
- Display data from both systems
- Maintain backward compatibility

### Phase 3: Data Migration (Future)
1. **Parallel Run**: Both systems active, new data to microservice
2. **Backfill**: Migrate historical data in batches
3. **Validation**: Verify data integrity
4. **Switch Over**: Route all traffic to microservice
5. **Decommission**: Remove legacy booking logic

### Phase 4: Complete Migration (Future)
- Migrate remaining features (search, reporting, etc.)
- Retire legacy database
- Full microservice architecture

---

## 🐳 Docker Services

### Service Overview

| Service | Container Name | Port | Purpose |
|---------|---------------|------|---------|
| `mysql` | `villa_ebg_db` | 3306 | Legacy database |
| `app` | `villa_ebg_app` | 8080 | Legacy PHP application |
| `microservice_db` | `microservice_db` | 3307 | Microservice database |
| `booking_microservice` | `booking_microservice` | 9000 | Symfony app (PHP-FPM) |
| `microservice_nginx` | `microservice_nginx` | 8001 | Nginx for Symfony |

### Useful Docker Commands

```bash
# View logs
docker-compose logs -f

# View specific service logs
docker logs villa_ebg_app
docker logs booking_microservice

# Restart services
docker-compose restart

# Stop everything
docker-compose down

# Stop and remove volumes (fresh start)
docker-compose down -v

# Rebuild containers
docker-compose up -d --build

# Execute commands in containers
docker exec -it booking_microservice php bin/console cache:clear
docker exec -it villa_ebg_db mysql -uroot -prootroot bookings
```

---

## 🧪 Testing

### Manual Testing Checklist

#### Legacy System
- [ ] View legacy bookings at http://localhost:8080
- [ ] Verify sample data from init.sql displays
- [ ] Check both "New Bookings" and "Legacy Bookings" sections appear

#### Microservice API
- [ ] GET /api/bookings returns empty array initially
- [ ] POST creates new booking
- [ ] GET shows newly created booking
- [ ] PUT updates booking status
- [ ] DELETE removes booking

#### Integration
- [ ] Create booking via web form
- [ ] Verify it appears in "New Bookings" section
- [ ] Confirm API call succeeded (check Network tab)
- [ ] Legacy bookings still display correctly

### Automated Testing (Future Enhancement)
```bash
# Unit tests
docker exec -it booking_microservice php bin/phpunit

# API integration tests
docker exec -it booking_microservice php bin/console test:api
```

---

## 🚀 AWS Deployment Strategy

### Recommended Approach: AWS ECS Fargate

**Architecture:**
```
┌────────────────────────────────────────────────────┐
│                  AWS Cloud                         │
│                                                    │
│  ┌──────────────────────────────────────────────┐  │
│  │     Application Load Balancer                │  │
│  │  /legacy → Legacy Task                       │  │
│  │  /api    → Microservice Task                 │  │
│  └──────────────────────────────────────────────┘  │
│              ↓                    ↓                │
│  ┌────────────────┐   ┌─────────────────────────┐  │
│  │  ECS Task      │   │    ECS Task             │  │
│  │  (Legacy PHP)  │   │    (Symfony)            │  │
│  └────────────────┘   └─────────────────────────┘  │
│         ↓                         ↓                │
│  ┌────────────────┐   ┌─────────────────────────┐  │
│  │  RDS MySQL     │   │    RDS MySQL            │  │
│  │  (Legacy)      │   │    (Microservice)       │  │
│  └────────────────┘   └─────────────────────────┘  │
└────────────────────────────────────────────────────┘
```

### Deployment Steps

#### 1. Push Docker Images to ECR
```bash
# Authenticate with ECR
aws ecr get-login-password --region us-west-2 | docker login --username AWS --password-stdin <account-id>.dkr.ecr.us-west-2.amazonaws.com

# Build and tag images
docker build -t villa-ebg-app:latest ./villa-ebg/public
docker build -t booking-microservice:latest ./bookings-microservice

# Tag for ECR
docker tag villa-ebg-app:latest <account-id>.dkr.ecr.us-west-2.amazonaws.com/villa-ebg-app:latest
docker tag booking-microservice:latest <account-id>.dkr.ecr.us-west-2.amazonaws.com/booking-microservice:latest

# Push to ECR
docker push <account-id>.dkr.ecr.us-west-2.amazonaws.com/villa-ebg-app:latest
docker push <account-id>.dkr.ecr.us-west-2.amazonaws.com/booking-microservice:latest
```

#### 2. Set Up RDS Databases
```bash
# Create legacy database
aws rds create-db-instance \
  --db-instance-identifier villa-ebg-legacy-db \
  --db-instance-class db.t3.micro \
  --engine mysql \
  --master-username admin \
  --master-user-password <password> \
  --allocated-storage 20

# Create microservice database
aws rds create-db-instance \
  --db-instance-identifier villa-ebg-microservice-db \
  --db-instance-class db.t3.micro \
  --engine mysql \
  --master-username admin \
  --master-user-password <password> \
  --allocated-storage 20
```

#### 3. Create ECS Task Definitions
```json
{
  "family": "villa-ebg-legacy",
  "containerDefinitions": [{
    "name": "legacy-app",
    "image": "<account-id>.dkr.ecr.us-west-2.amazonaws.com/villa-ebg-app:latest",
    "portMappings": [{"containerPort": 80}],
    "environment": [
      {"name": "DB_HOST", "value": "<rds-endpoint>"},
      {"name": "MICROSERVICE_URL", "value": "http://microservice.local"}
    ]
  }]
}
```

#### 4. Deploy via ECS
- Create ECS cluster
- Define services for each container
- Configure ALB routing rules
- Set up auto-scaling policies

### Alternative: AWS Lightsail (Simpler)

For a simpler deployment suitable for POCs:

1. Create Lightsail instance (Ubuntu 22.04, $10/month plan)
2. Install Docker and Docker Compose
3. Upload project files via SCP
4. Run `docker-compose up -d`
5. Configure firewall rules for ports 8080, 8001

**Note:** The project experienced dependency issues during AWS deployment that would require additional troubleshooting. The local Docker environment is fully functional and production-ready architecture is documented above.

---

## 🔧 Troubleshooting

### Common Issues

#### Port Already in Use
```bash
# Check what's using the port
lsof -i :8080

# Kill the process or change docker-compose.yml port mapping
```

#### Database Connection Failed
```bash
# Check database is healthy
docker-compose ps

# View database logs
docker logs villa_ebg_db

# Verify connection from app
docker exec -it villa_ebg_app mysql -h mysql -uroot -prootroot -e "SELECT 1"
```

#### Microservice Returns 500 Error
```bash
# Check Symfony logs
docker exec -it booking_microservice cat /var/www/var/log/dev.log

# Clear cache
docker exec -it booking_microservice php bin/console cache:clear

# Check database tables exist
docker exec -it booking_microservice php bin/console doctrine:schema:update --dump-sql
```

#### Composer/Vendor Issues
```bash
# Reinstall dependencies
docker exec -it booking_microservice composer install --no-interaction

# Rebuild autoloader
docker exec -it booking_microservice composer dump-autoload
```

---

## 📊 Performance Considerations

### Current Setup (Development)
- Single server deployment
- Suitable for POC and testing
- ~100 concurrent users

### Production Recommendations
1. **Database**: 
   - Use RDS with read replicas
   - Enable query caching
   - Set up automated backups

2. **Application**:
   - Horizontal scaling via ECS/Kubernetes
   - Redis for session management
   - CDN for static assets

3. **Monitoring**:
   - CloudWatch for metrics
   - Application Performance Monitoring (APM)
   - Error tracking (Sentry, Rollbar)

---

## 🔐 Security Considerations

### Implemented
- ✅ Separate databases prevent data leakage
- ✅ Input validation via Symfony Validator
- ✅ Parameterized queries prevent SQL injection
- ✅ Docker network isolation

### Production Requirements
- [ ] HTTPS/TLS encryption
- [ ] API authentication (OAuth2/JWT)
- [ ] Rate limiting
- [ ] Database encryption at rest
- [ ] Secrets management (AWS Secrets Manager)
- [ ] Security headers (CORS, CSP)
- [ ] Regular dependency updates

---

## 📈 Future Enhancements

### Short Term
- [ ] Add authentication/authorization
- [ ] Implement API rate limiting
- [ ] Add comprehensive logging
- [ ] Create API documentation (Swagger/OpenAPI)
- [ ] Set up CI/CD pipeline

### Medium Term
- [ ] Migrate additional features to microservice
- [ ] Implement caching layer (Redis)
- [ ] Add event-driven architecture (message queue)
- [ ] Create admin dashboard
- [ ] Add monitoring and alerting

### Long Term
- [ ] Complete legacy system retirement
- [ ] Multi-region deployment
- [ ] Microservices for other domains
- [ ] GraphQL API layer
- [ ] Service mesh implementation

---

## 👥 Contributors

- **Developer**: [Your Name]
- **Project**: Legacy System Modernization POC
- **Date**: December 2024

---

## 🙏 Acknowledgments

This project demonstrates real-world microservices migration patterns and serves as a blueprint for modernizing legacy PHP applications.

**Key Takeaways:**
1. ✅ Microservices enable gradual modernization
2. ✅ API-first design allows technology flexibility
3. ✅ Docker simplifies local development and deployment
4. ✅ Separate databases enable independent scaling
5. ✅ Modern frameworks improve developer experience
