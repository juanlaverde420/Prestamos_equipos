# Observabilidad - PrestamoEquipos
## Semana 10 - Logs y Métricas con Docker

---

## Contexto del proyecto

El proyecto corre con Docker Compose (`compose.prod.yml`) y tiene dos servicios:
- **web** → PHP 8.2 + Apache (puerto 8080)
- **db** → MySQL 8.0

---

## Actividad 4 — Logs y métricas en contenedor individual

### Levantar un contenedor de prueba (nginx)

```bash
docker run -d --name obs-nginx -p 8088:80 nginx:alpine
```

### Consultar logs

```bash
docker logs obs-nginx
```

### Ver logs en tiempo real (abrir el navegador en http://localhost:8088 para generar tráfico)

```bash
docker logs -f obs-nginx
```

### Ver métricas de consumo de recursos (en otra terminal)

```bash
docker stats obs-nginx
```

**Campos importantes de `docker stats`:**

| Campo | Significado |
|---|---|
| CPU % | Porcentaje de CPU usado por el contenedor |
| MEM USAGE / LIMIT | Memoria usada vs límite disponible |
| NET I/O | Tráfico de red entrante / saliente |
| BLOCK I/O | Lecturas y escrituras en disco |

### Limpiar al finalizar

```bash
docker stop obs-nginx
docker rm obs-nginx
```

---

## Actividad 5 — Logs con Docker Compose (proyecto real)

### Levantar el proyecto

```bash
# Desde la raíz del proyecto PrestamoEquipos
docker compose -f compose.prod.yml up -d
```

### Ver el estado de los servicios

```bash
docker compose -f compose.prod.yml ps
```

### Ver logs de todos los servicios

```bash
docker compose -f compose.prod.yml logs
```

### Seguir logs en tiempo real del servicio web

```bash
docker compose -f compose.prod.yml logs -f web
```

### Seguir logs del servicio de base de datos

```bash
docker compose -f compose.prod.yml logs -f db
```

### Ver métricas de ambos contenedores del proyecto

```bash
docker stats
```

### Bajar el entorno

```bash
docker compose -f compose.prod.yml down
```

---

## Interpretación de logs del proyecto PrestamoEquipos

Cuando se accede a `http://localhost:8080/login.php`, en los logs del servicio `web` aparecen líneas como:

```
web-1  | 172.18.0.1 - - [24/Jun/2026:10:00:00 +0000] "GET /login.php HTTP/1.1" 200 1234
```

Esto indica: IP de origen, fecha/hora, método HTTP, archivo solicitado, código de respuesta (200 = OK) y tamaño en bytes.

Si hay un error de conexión a la base de datos, en los logs del servicio `web` aparecería algo como:

```
web-1  | PHP Fatal error: Uncaught PDOException: SQLSTATE[HY000] [2002] ...
```

Esto permite identificar rápidamente si el problema está en la app o en la base de datos.
