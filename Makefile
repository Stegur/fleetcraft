PHP=php

install:
	composer install

serve: 
	$(PHP) -S localhost:8080 -t public

migrate:
	php vendor/bin/doctrine-migrations migrations:migrate --no-interaction --configuration=migrations.php --db-configuration=migrations-db.php

migrate-generate:
	php vendor/bin/doctrine-migrations migrations:generate --configuration=migrations.php --db-configuration=migrations-db.php

test:
	$(PHP) vendor/bin/pest

stan:
	vendor/bin/phpstan analyse src --level=8

cs-fix:
	vendor/bin/php-cs-fixer fix

qa: stan test
