# Bookshelf API

API REST pública de livros e gêneros, construída com Laravel 12, PHP 8.4 e MySQL 8.4. O [tutorial completo em português](laravel.html) explica a implementação em 12 passos. Abra esse arquivo no navegador; ele funciona sem servidor.

## Executar com PHP local

Requisitos: PHP 8.4, Composer 2 e Docker com Compose v2. Instale as extensões `pdo_mysql`, `pdo_sqlite`, `mbstring`, `xml`, `curl`, `zip` e `bcmath`.

Na raiz do repositório:

```sh
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d --wait mysql
php artisan migrate --seed
composer dev
```

O `.env.example` já contém as credenciais do MySQL local. Ao editar configurações, execute `php artisan config:clear`. A API responde em `http://localhost:8000`; `/` retorna `{"message":"Bookshelf API"}` e `/up` verifica a saúde da aplicação.

## Executar tudo no Docker

```sh
cp .env.example .env
docker compose build php
docker compose run --rm --no-deps php composer install
docker compose run --rm --no-deps php php artisan key:generate
docker compose up -d --wait
docker compose exec php php artisan migrate --seed
```

O compose define `DB_HOST=mysql` dentro do container e espera o MySQL ficar saudável. O volume `.:/app` permite editar o código localmente; por isso, as dependências precisam existir no diretório montado antes de iniciar o servidor. As portas 8000 e 3306 ficam acessíveis apenas pelo localhost.

Use `docker compose exec php` antes de comandos PHP, Composer ou Pint. Execute `curl` na sua máquina. O serviço PHP já inicia o servidor; execute um único modo por vez para evitar disputa pela porta 8000. Para parar os containers sem apagar o banco, use `docker compose down`.

## Contrato da API

| Método | Rota | Resultado |
| --- | --- | --- |
| GET | `/api/genres`, `/api/books` | Lista em `data`, ordenada por ID; 200 |
| POST | `/api/genres`, `/api/books` | Registro criado em `data`; 201 |
| GET | `/api/genres/{genre}`, `/api/books/{book}` | Registro em `data`; 200 |
| PUT / PATCH | `/api/genres/{genre}`, `/api/books/{book}` | Atualização parcial em `data`; 200 |
| DELETE | `/api/genres/{genre}`, `/api/books/{book}` | Corpo vazio; 204 |

Gêneros exigem `name`; `description` pode ser nula e aceita até 16000 caracteres. Livros exigem `genre_id` existente, `title` e `author`. `pages` aceita inteiro de 1 a 2147483647 ou nulo; `rating`, inteiro de 1 a 5 ou nulo. `status` aceita `to_read`, `reading` e `finished`, com padrão `to_read` quando omitido. Em atualizações, campos omitidos são preservados e campos opcionais podem ser explicitamente anulados.

Todos os livros retornam o gênero aninhado, inclusive após criação ou troca de gênero. IDs aceitam de 1 a 18 dígitos; registros ausentes ou IDs fora desse formato retornam 404. Dados inválidos retornam 422 com `errors`. Erros da API usam JSON mesmo sem o header `Accept`. Excluir um gênero também exclui seus livros em cascata.

```sh
curl -i -X POST http://localhost:8000/api/books \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"genre_id":1,"title":"Dracula","author":"Bram Stoker"}'
```

Os seeders criam 4 gêneros e 12 livros. `php artisan db:seed` pode ser repetido sem duplicar os exemplos e restaura seus campos. Para reconstruir a base de exercícios, use `php artisan migrate:fresh --seed`: esse comando apaga todas as tabelas do banco configurado.

## Verificar o projeto

```sh
composer check
```

Esse comando compara os 26 exemplos finais completos da aplicação no tutorial com seus arquivos, verifica o estilo com Pint e executa os testes Pest. Os testes automatizados e as ferramentas de manutenção ficam apenas no repositório; o tutorial ensina a verificar a API manualmente com `curl`. Os testes usam SQLite em memória e uma chave exclusiva para testes, sem precisar de `.env` local ou MySQL. A conexão MySQL do desenvolvimento é independente dessa configuração.

```sh
composer test            # testes da API, incluindo validação e cascata
composer tutorial:check  # comparação exata dos exemplos finais
composer tutorial:sync   # atualiza os exemplos a partir dos arquivos
./vendor/bin/pint        # aplica o estilo Laravel
```

Após alterar código, execute Pint, atualize as explicações e resultados esperados no tutorial, rode `composer tutorial:sync` e depois `composer check`. As versões intermediárias do tutorial mostram a evolução didática; os blocos finais identificados por `data-source` reproduzem os arquivos exatamente.

## Imagem para publicação

```sh
docker build -t bookshelf-api .
```

O `Dockerfile` usa Apache na porta 80 do container, publica apenas `public/`, habilita OPcache e instala dependências sem os pacotes de desenvolvimento. Ele define `APP_ENV=production`, `APP_DEBUG=false` e logs em stderr. Forneça `APP_KEY` e as credenciais do banco no ambiente de execução; execute `php artisan migrate --force` e configure HTTPS na infraestrutura. O compose é destinado ao desenvolvimento. Nesta etapa didática, os endpoints permanecem públicos; a autenticação é uma extensão apresentada ao final do tutorial.
