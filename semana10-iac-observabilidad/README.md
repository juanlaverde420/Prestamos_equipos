# Semana 10 - IaC y Observabilidad
## Proyecto: Sistema de Gestión de Préstamo de Equipos - SENA CTMA

**Aprendiz:** Miguel  
**Programa:** Análisis y Desarrollo de Software - ADSO  
**Componente:** DevOps y Contenedores (Docker)  
**Instructor:** Wilson Castro Gil  

---

## Propósito del laboratorio

Aplicar los conceptos de Infraestructura como Código (IaC) y Observabilidad sobre el proyecto real
de gestión de préstamo de equipos desarrollado durante el semestre, usando Terraform para
documentar la infraestructura del entorno de desarrollo local y comandos Docker para consultar
logs y métricas de los contenedores del proyecto.

---

## Estructura del laboratorio

```
semana10-iac-observabilidad/
├── iac/              # Configuración Terraform (IaC)
│   ├── main.tf       # Definición de recursos locales
│   └── infra-generada.txt  # Archivo generado por Terraform (ignorado en git)
├── app/              # Referencia a la app del proyecto
├── observabilidad/   # Comandos y notas de observabilidad Docker
│   └── comandos-observabilidad.md
└── evidencias/       # Capturas de pantalla de cada actividad
```

---

## Tecnologías usadas en el proyecto base

| Componente | Tecnología |
|---|---|
| Backend | PHP 8.2 + Apache |
| Base de datos | MySQL 8.0 |
| Contenedores | Docker + Docker Compose |
| CI/CD | GitHub Actions |
| IaC | Terraform (local provider) |
