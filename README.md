# Ranking de Movimento

Implementação em **PHP puro (sem framework)** de um endpoint RESTful que retorna o ranking de um movimento com base no recorde pessoal de cada usuário.

## O que a solução entrega

- busca do movimento por **ID** ou **nome**
- retorno em **JSON**
- ranking ordenado pelo maior recorde pessoal
- tratamento de **empate** com a mesma posição usando `DENSE_RANK()`
- estrutura simples e clara, com separação por responsabilidade

## Requisitos

- PHP 8.2+
- MySQL 8+
- extensões PHP:
  - `pdo`
  - `pdo_mysql`
  - `json`

## Como rodar localmente

### 1. Baixar o projeto

Baixe o ZIP, extraia a pasta e entre nela.

### 2. Configurar ambiente

Copie o arquivo de exemplo:

```bash
cp .env.example .env
```

Depois ajuste o `.env` com os dados do seu MySQL:

```env
APP_ENV=local
APP_DEBUG=true
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=ranking_movimento
DB_USER=root
DB_PASS=root
```

### 3. Criar banco e importar dados

No MySQL, rode o arquivo abaixo:

```bash
mysql -u root -p < database/init.sql
```

### 4. Subir o servidor

```bash
php -S localhost:8000 -t public
```

## Endpoints

### 1. Por path parameter

```http
GET /api/movements/{id-ou-nome}/ranking
```

Exemplos:

```bash
curl http://localhost:8000/api/movements/1/ranking
curl "http://localhost:8000/api/movements/Deadlift/ranking"
curl "http://localhost:8000/api/movements/Back%20Squat/ranking"
```

### 2. Por query parameter

```http
GET /api/ranking?movement={id-ou-nome}
```

Exemplo:

```bash
curl "http://localhost:8000/api/ranking?movement=Deadlift"
```

## Exemplo de resposta

### `GET /api/movements/Deadlift/ranking`

```json
{
  "movement": {
    "id": 1,
    "name": "Deadlift"
  },
  "ranking": [
    {
      "position": 1,
      "user": "Jose",
      "personal_record": 190,
      "personal_record_date": "2021-01-06 00:00:00"
    },
    {
      "position": 2,
      "user": "Joao",
      "personal_record": 180,
      "personal_record_date": "2021-01-02 00:00:00"
    },
    {
      "position": 3,
      "user": "Paulo",
      "personal_record": 170,
      "personal_record_date": "2021-01-01 00:00:00"
    }
  ]
}
```

### Exemplo com empate

Para `Back Squat`, Joao e Jose possuem o mesmo recorde pessoal (`130.0`) e compartilham a posição `1`:

```json
{
  "movement": {
    "id": 2,
    "name": "Back Squat"
  },
  "ranking": [
    {
      "position": 1,
      "user": "Joao",
      "personal_record": 130,
      "personal_record_date": "2021-01-03 00:00:00"
    },
    {
      "position": 1,
      "user": "Jose",
      "personal_record": 130,
      "personal_record_date": "2021-01-03 00:00:00"
    },
    {
      "position": 2,
      "user": "Paulo",
      "personal_record": 125,
      "personal_record_date": "2021-01-03 00:00:00"
    }
  ]
}
```

## Decisões técnicas

### Ranking calculado no banco

A solução usa MySQL 8 com window functions:

- `ROW_NUMBER()` para selecionar o melhor recorde por usuário
- `DENSE_RANK()` para gerar o ranking respeitando empates

Isso reduz complexidade no PHP e deixa a regra de negócio centralizada na consulta.

### Critério da data do recorde

Quando um usuário atinge o mesmo maior valor mais de uma vez, a API retorna a **primeira data** em que o recorde foi alcançado, usando esta ordenação:

```sql
ORDER BY pr.value DESC, pr.date ASC, pr.id ASC
```

### Segurança e clareza

- `PDO` com prepared statements
- `strict_types=1`
- respostas JSON padronizadas
- configuração por variáveis de ambiente
- separação simples entre Controller, Service e Repository

### Performance

Foi adicionado o índice:

```sql
INDEX idx_personal_record_movement_user_value_date (movement_id, user_id, value, date)
```

Ele ajuda na consulta filtrada por movimento com avaliação dos melhores recordes por usuário.

## Estrutura do projeto

```text
.
├── public/
│   └── index.php
├── src/
│   ├── bootstrap.php
│   ├── Controller/
│   ├── Database/
│   ├── Http/
│   ├── Repository/
│   └── Service/
├── database/
│   └── init.sql
├── .env.example
├── .gitignore
├── composer.json
└── README.md
```

## Melhorias futuras

- testes automatizados de integração
- Docker Compose com PHP + MySQL
- versionamento da API em `/api/v1`
- paginação para rankings muito grandes
