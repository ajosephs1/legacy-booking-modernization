#!/bin/bash
# Simple deployment script

echo "Building Docker images..."
docker-compose build

echo "Saving images..."
docker save villa-ebg-app:latest | gzip > app.tar.gz
docker save booking-microservice:latest | gzip > microservice.tar.gz

echo "Images saved! Upload these to your AWS instance."
echo "Then run: docker load < app.tar.gz && docker load < microservice.tar.gz"
