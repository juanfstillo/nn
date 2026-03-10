.PHONY: up down build logs bash test migrate fresh key install ready doctor health

up:
	docker compose up -d

down:
	docker compose down

build:
	docker compose build

logs:
	docker compose logs -f

bash:
	docker compose exec app bash

test:
	docker compose exec app php artisan test

migrate:
	docker compose exec app php artisan migrate

fresh:
	docker compose exec app php artisan migrate:fresh

key:
	docker compose exec app php artisan key:generate

install:
	docker compose exec app composer install

# Hit readiness endpoint (requires stack up; use make up first)
ready:
	curl -s http://localhost:8088/api/ready

# Hit health endpoint
health:
	curl -s http://localhost:8088/api/health

# Show container status and health
doctor:
	docker compose ps
	@echo "---"
	@echo "Ports: nginx=8088, mysql=3307, mongo=27018, redis=6380"
