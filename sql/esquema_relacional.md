# Esquema relacional PJ2

```mermaid
erDiagram
    GAMEMASTERS ||--o{ OCUPACIONS : gestiona
    SALES ||--o{ MODULS : conte
    MODULS ||--o{ LLOCS_JOC : agrupa
    MODULS ||--o{ OCUPACIONS : registra
    LLOCS_JOC ||--o{ INCIDENCIES : reporta
    GAMEMASTERS ||--o{ INCIDENCIES : crea

    GAMEMASTERS {
        int id PK
        varchar username UK
        varchar password
        varchar nom
        varchar cognom
        enum rol
    }
    SALES {
        int id PK
        varchar nom UK
        enum tipus
        varchar imagen
    }
    MODULS {
        int id PK
        int sala_id FK
        varchar nom
        varchar tipus
        int capacitat
    }
    LLOCS_JOC {
        int id PK
        varchar codigo UK
        int modul_id FK
        enum estado
    }
    OCUPACIONS {
        int id PK
        int modul_id FK
        int gamemaster_id FK
        int num_jugadors
        datetime data_inici
        datetime data_fi
        enum estado
    }
    INCIDENCIES {
        int id PK
        int puesto_id FK
        int reportada_por FK
        varchar descripcion
        enum estado
        datetime fecha_creacion
        datetime fecha_resolucion
    }
```

`llocs_joc.modul_id` pot ser NULL quan el lloc està lliure en l'inventari o fora de producció. Si s'elimina un gamemaster, la clau forana posa el seu id a NULL i no esborra l'històric.

Les reserves cancel·lades conserven el seu registre a `ocupacions` amb l'estat `cancelada`, de manera que continuen disponibles al filtre de l'històric.