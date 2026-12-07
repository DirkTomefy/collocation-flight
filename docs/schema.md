# Modèle de données

```mermaid
erDiagram
    users ||--o{ orders : saisit
    customers ||--o{ orders : passe
    orders ||--|{ order_lines : contient
    products ||--o{ order_lines : concerne
    categories ||--o{ products : classe

    users { int id PK
            text name
            text email UK
            text password_hash
            text role
            int failed_attempts
            text locked_until
            text created_at }
    customers { int id PK
                text name
                text phone
                text address
                text created_at
                text updated_at }
    categories { int id PK
                 text name UK }
    products { int id PK
               int category_id FK
               text name UK
               int price
               int available
               text created_at }
    orders { int id PK
             int customer_id FK
             int user_id FK
             text status
             text created_at
             text updated_at }
    order_lines { int id PK
                  int order_id FK
                  int product_id FK
                  int quantity
                  int unit_price }
```
