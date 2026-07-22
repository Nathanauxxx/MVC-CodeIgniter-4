# API de Gestão de Propostas — Teste Técnico

API REST versionada (`/api/v1`) para gerenciamento de propostas comerciais, construída com **CodeIgniter 4.7** e **PHP 8.2**.

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Framework | CodeIgniter 4.7.4 |
| Linguagem | PHP 8.2 |
| Banco de Dados | MySQL 8.0 |
| Containerização | Docker + Docker Compose |
| Testes | PHPUnit 10 |

## Pré-requisitos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) instalado e rodando

## Como executar localmente

```bash
# 1. Clone o repositório
git clone <url-do-repositório>
cd <nome-do-repositório>

# 2. Suba os containers (PHP + MySQL)
docker-compose up -d --build

# 3. Instale as dependências do Composer
docker exec ci4_app composer install

# 4. Rode as migrations (cria as tabelas no banco)
docker exec ci4_app php spark migrate

# 5. (Opcional) Popule o banco com dados de exemplo
docker exec ci4_app php spark db:seed DatabaseSeeder
```

A API estará disponível em: **http://localhost:8080**

## Endpoints

### Clientes

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/api/v1/clientes` | Criar cliente (valida CPF/CNPJ) |
| `GET` | `/api/v1/clientes/{id}` | Buscar cliente por ID |

### Propostas

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/api/v1/propostas` | Criar proposta (requer `Idempotency-Key`) |
| `GET` | `/api/v1/propostas` | Listar com filtros, ordenação e paginação |
| `GET` | `/api/v1/propostas/{id}` | Buscar proposta por ID |
| `PATCH` | `/api/v1/propostas/{id}` | Atualizar campos (requer `versao`) |
| `DELETE` | `/api/v1/propostas/{id}` | Exclusão lógica (soft delete) |

### Transições de Status

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/api/v1/propostas/{id}/submit` | DRAFT → SUBMITTED (requer `Idempotency-Key`) |
| `POST` | `/api/v1/propostas/{id}/approve` | SUBMITTED → APPROVED |
| `POST` | `/api/v1/propostas/{id}/reject` | SUBMITTED → REJECTED |
| `POST` | `/api/v1/propostas/{id}/cancel` | DRAFT/SUBMITTED → CANCELED |

### Auditoria

| Método | Endpoint | Descrição |
|---|---|---|
| `GET` | `/api/v1/propostas/{id}/auditoria` | Histórico de auditoria da proposta |

## Filtros e Paginação (GET /api/v1/propostas)

| Parâmetro | Tipo | Exemplo | Descrição |
|---|---|---|---|
| `status` | string | `?status=DRAFT` | Filtra por status |
| `origem` | string | `?origem=API` | Filtra por origem |
| `cliente_id` | int | `?cliente_id=1` | Filtra por cliente |
| `produto` | string | `?produto=seguro` | Busca parcial no produto |
| `sort_by` | string | `?sort_by=valor_mensal` | Campo de ordenação |
| `sort_order` | string | `?sort_order=ASC` | Direção (ASC/DESC) |
| `page` | int | `?page=2` | Página |
| `limit` | int | `?limit=20` | Itens por página |

## Headers Importantes

| Header | Quando usar | Descrição |
|---|---|---|
| `Content-Type` | Sempre (POST/PATCH) | `application/json` |
| `Idempotency-Key` | POST criar / POST submit | Previne duplicidade de requisições |
| `X-User` | Sempre (opcional) | Identifica o ator na auditoria (ex: `user:123`) |

## Regras de Negócio Implementadas

### Máquina de Estados (Status)
```
DRAFT → SUBMITTED → APPROVED (final)
                   → REJECTED (final)
DRAFT/SUBMITTED → CANCELED (final)
```
Estados finais (APPROVED, REJECTED, CANCELED) são **imutáveis**.

### Idempotência
Requisições de criação (`POST /propostas`) e submit (`POST /propostas/{id}/submit`) exigem o header `Idempotency-Key`. Se a mesma chave for enviada novamente, a API retorna `409 Conflict`.

### Optimistic Lock
Toda operação de atualização (`PATCH`) ou mudança de status exige o campo `versao` no body. Se a versão enviada não corresponder à versão atual no banco, a API retorna `409 Conflict`, prevenindo concorrência.

### Auditoria
Toda mudança de status, atualização de campos ou exclusão lógica é registrada na tabela `auditoria_propostas` com: ator, evento, payload detalhado e timestamp.

### Validação de CPF/CNPJ
O campo `documento` do cliente passa por validação algorítmica completa (dígitos verificadores) tanto para CPF (11 dígitos) quanto CNPJ (14 dígitos).

## Executar Testes

```bash
docker exec ci4_app vendor/bin/phpunit
```

### Testes implementados:
- ✅ Teste de idempotência (criação duplicada bloqueada)
- ✅ Teste de transição válida de status
- ✅ Teste de transição inválida de status (estado final)
- ✅ Teste de conflito de versão (Optimistic Lock)
- ✅ Teste de busca com filtros e paginação
- ✅ Teste de fluxo completo (DRAFT → SUBMITTED → APPROVED)

## Estrutura do Projeto

```
app/
├── Config/
│   ├── Routes.php          # Definição de todas as rotas da API
│   └── Validation.php      # Registro de regras customizadas
├── Controllers/
│   └── Api/V1/
│       ├── Clientes.php    # Controller de Clientes
│       └── Propostas.php   # Controller de Propostas
├── Database/
│   ├── Migrations/         # Criação das tabelas
│   └── Seeds/
│       └── DatabaseSeeder.php
├── Models/
│   ├── ClienteModel.php
│   ├── PropostaModel.php
│   └── AuditoriaPropostaModel.php
├── Services/
│   └── PropostaService.php # Regras de negócio (Idempotência, Lock, State Machine)
└── Validation/
    └── DocumentoRules.php  # Validação algorítmica de CPF/CNPJ
tests/
└── Feature/
    └── PropostaApiTest.php # Testes automatizados
```

## Exemplo de Uso (curl)

```bash
# Criar cliente
curl -X POST http://localhost:8080/api/v1/clientes \
  -H "Content-Type: application/json" \
  -d '{"nome":"João Silva","email":"joao@email.com","documento":"52998224725"}'

# Criar proposta
curl -X POST http://localhost:8080/api/v1/propostas \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: minha-chave-unica-001" \
  -H "X-User: user:1" \
  -d '{"cliente_id":1,"produto":"Seguro de Vida","valor_mensal":299.90,"origem":"API"}'

# Submeter proposta
curl -X POST http://localhost:8080/api/v1/propostas/1/submit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: submit-chave-001" \
  -H "X-User: user:1" \
  -d '{"versao":1}'

# Aprovar proposta
curl -X POST http://localhost:8080/api/v1/propostas/1/approve \
  -H "Content-Type: application/json" \
  -H "X-User: user:1" \
  -d '{"versao":2}'

# Listar propostas com filtro e paginação
curl "http://localhost:8080/api/v1/propostas?status=DRAFT&sort_by=valor_mensal&sort_order=DESC&page=1&limit=10"

# Ver auditoria
curl http://localhost:8080/api/v1/propostas/1/auditoria
```
