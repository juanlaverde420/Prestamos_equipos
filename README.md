# Sistema de Préstamo de Equipos 🖥️

Aplicación web para la gestión de préstamos de equipos tecnológicos. Desarrollada en **PHP 8.2** con **MySQL 8.0**, contenerizada con **Docker** y con pipeline **CI/CD** mediante **GitHub Actions**.

---

## Instrucciones de Ejecución

### Requisitos previos

- Docker Desktop instalado y en ejecución
- Git instalado
- Puerto 8080 disponible en tu máquina

### 1. Clonar el repositorio

```bash
git clone https://github.com/<tu-usuario>/PrestamoEquipos.git
cd PrestamoEquipos
```

### 2. Crear el archivo de secreto de base de datos

```bash
mkdir -p secrets
echo "tu_password_segura" > secrets/db_password.txt
```

> ⚠️ **Nunca subas `secrets/` al repositorio.** Está incluido en `.gitignore`.

### 3. Levantar los contenedores

```bash
docker compose -f compose.prod.yml up -d --build
```

### 4. Verificar que los servicios estén corriendo

```bash
docker compose -f compose.prod.yml ps
```

Deberías ver dos servicios activos: `web` (PHP/Apache) y `db` (MySQL).

### 5. Abrir la aplicación

Ingresa a tu navegador: [http://localhost:8080/login.php](http://localhost:8080/login.php)

### 6. Detener los contenedores

```bash
docker compose -f compose.prod.yml down
```

Para eliminar también los datos persistidos (volumen MySQL):

```bash
docker compose -f compose.prod.yml down -v
```

---

## Explicación Técnica

### Arquitectura

El sistema está compuesto por dos servicios orquestados con Docker Compose:

| Servicio | Imagen | Puerto | Descripción |
|----------|--------|--------|-------------|
| `web`    | `php:8.2-apache` (imagen propia) | 8080 | Servidor Apache con PHP y extensiones PDO/MySQL |
| `db`     | `mysql:8.0` | interno | Base de datos relacional MySQL |

### Estructura del proyecto

```
PrestamoEquipos/
├── .github/
│   └── workflows/
│       ├── ci-basica.yml          # Workflow 1: CI básica en cada push
│       ├── ci-validacion.yml      # Workflow 2: Validación de estructura
│       ├── artifact-demo.yml      # Workflow 3: Generación de artefacto
│       └── ci-cd-pipeline.yml     # Workflow 4: Pipeline CI/CD completo
├── secrets/
│   └── db_password.txt            # Excluido del repositorio
├── admin_equipos.php
├── admin_inventario.php
├── admin_matriz.php
├── admin_solicitudes.php
├── config.php                     # Conexión PDO + funciones de sesión
├── login.php
├── logout.php
├── registro.php
├── usuario.php
├── Dockerfile                     # Imagen PHP 8.2 Apache personalizada
├── compose.prod.yml               # Orquestación de servicios
├── .dockerignore
└── README.md
```

### Seguridad implementada

- **Docker Secrets**: la contraseña de MySQL se pasa como secreto (`/run/secrets/db_password`), nunca como variable de entorno en texto plano.
- **PDO con prepared statements**: toda conexión a la base de datos usa PDO con modo de error por excepción.
- **Sesiones PHP**: control de acceso con roles (`administrador` / `usuario`).
- **Healthchecks**: ambos servicios tienen verificaciones de salud para garantizar disponibilidad antes de aceptar conexiones.

### Pipeline CI/CD con GitHub Actions

El repositorio implementa cuatro workflows que cubren los conceptos de la Semana 7:

| Archivo | Trigger | Propósito |
|---------|---------|-----------|
| `ci-basica.yml` | `push` a `main` | Valida que el repositorio responde (Actividad 1) |
| `ci-validacion.yml` | `push` / `pull_request` a `main` | Verifica archivos clave del proyecto (Actividad 3) |
| `artifact-demo.yml` | Manual (`workflow_dispatch`) | Genera y sube un artefacto de evidencia (Actividad 4) |
| `ci-cd-pipeline.yml` | `push` a `main` / manual | Pipeline de dos jobs: CI + CD simulado (Actividad 5) |

---

## Conclusión

Este proyecto aplica los principios de **Integración y Entrega Continua (CI/CD)** sobre una aplicación web PHP/MySQL real, demostrando cómo GitHub Actions permite automatizar validaciones, detectar errores tempranos y preparar despliegues de forma trazable.

La implementación con **Docker** garantiza que el entorno sea reproducible en cualquier máquina, eliminando el problema del "en mi PC funciona". Los **workflows** actúan como guardianes del repositorio: cualquier push que rompa la estructura del proyecto será detectado automáticamente antes de llegar a producción.

Como equipo ADSO aprendimos que el control de versiones no es solo guardar código, sino construir un historial con significado, donde cada commit representa un avance claro y cada pipeline automatizado es una red de seguridad que protege la calidad del software.

---

*Proyecto formativo ADSO – Semana 7 CI/CD · SENA CTMA · 2026*