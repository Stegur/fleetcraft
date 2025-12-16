PHP = php
COMPOSER = composer
PSTAN = vendor/bin/phpstan
PEST = vendor/bin/pest
CS_FIXER = vendor/bin/php-cs-fixer
MIGRATIONS = vendor/bin/doctrine-migrations

.DEFAULT_GOAL := help

help:
	@echo ""
	@echo "FleetCraft Makefile – available commands"
	@echo ""
	@echo "  make install            Install PHP dependencies"
	@echo "  make serve              Run local dev server on http://localhost:8080"
	@echo "  make migrate            Run database migrations"
	@echo "  make migrate-generate   Generate new migration class"
	@echo "  make test               Run Pest test suite"
	@echo "  make stan               Run PHPStan static analysis"
	@echo "  make cs-fix             Run PHP CS Fixer"
	@echo "  make qa                 Run full QA pipeline (PHPStan + Tests)"
	@echo ""

install:
	$(COMPOSER) install

serve:
	$(PHP) -S localhost:8080 -t public

migrate:
	$(PHP) $(MIGRATIONS) migrations:migrate --no-interaction \
		--configuration=migrations.php \
		--db-configuration=migrations-db.php

migrate-generate:
	$(PHP) $(MIGRATIONS) migrations:generate \
		--configuration=migrations.php \
		--db-configuration=migrations-db.php

test:
	$(PHP) $(PEST)

stan:
	$(PSTAN) analyse src --level=8

cs-fix:
	$(CS_FIXER) fix

qa: cs-fix stan test
