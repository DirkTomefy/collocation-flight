# Modèle de données

![Schéma du modèle de données](schema.png)

```mermaid
erDiagram
    users ||--o{ orders : "saisit (RESTRICT)"
    users ||--o{ tokens : "possède (CASCADE)"
    users |o--o{ audit_logs : "agit (SET NULL)"
    users |o--o{ stock_movements : "fait (SET NULL)"
    products ||--o{ stock_movements : "historique (RESTRICT)"
    customers ||--o{ orders : "passe (RESTRICT)"
    orders ||--|{ order_lines : "contient (CASCADE)"
    products ||--o{ order_lines : "concerne (RESTRICT)"
    categories ||--o{ products : "classe (RESTRICT)"

    users { int id PK
            text name
            text email UK
            text password_hash
            text role "user, gestionnaire, admin"
            int failed_attempts
            text locked_until
            text email_verified_at
            text pending_email "nouvelle adresse non confirmée"
            text created_at }
    customers { int id PK
                text name
                text phone
                text address
                text created_at
                text updated_at
                text deleted_at "rempli = supprimé" }
    categories { int id PK
                 text name UK }
    products { int id PK
               int category_id FK
               text name UK
               int price "supérieur à 0"
               int available "0 ou 1"
               int stock "0 ou plus"
               text created_at
               text deleted_at }
    orders { int id PK
             int customer_id FK
             int user_id FK
             text status "draft, validated, delivered, cancelled"
             text created_at
             text updated_at
             text deleted_at }
    order_lines { int id PK
                  int order_id FK
                  int product_id FK
                  int quantity "supérieur à 0"
                  int unit_price "supérieur à 0" }
    tokens { int id PK
             int user_id FK
             text token_hash UK
             text type "reset, verify, change"
             text expires_at
             text used_at
             text created_at }
    stock_movements { int id PK
                      int product_id FK
                      int user_id FK
                      int delta "différent de 0"
                      int stock_before
                      int stock_after
                      text reason
                      text created_at }
    audit_logs { int id PK
                 int user_id FK
                 text action
                 text target_type
                 int target_id
                 text details "jamais de mot de passe ni de jeton"
                 text created_at }
    verification_requests { int id PK
                            text email
                            text requested_at }
    reset_requests { int id PK
                     text email "adresse demandée, connue ou non"
                     text requested_at }
```
