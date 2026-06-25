terraform {
  required_providers {
    local = {
      source  = "hashicorp/local"
      version = "~> 2.5"
    }
  }
}

# -------------------------------------------------------
# Recurso 1: Documentacion de infraestructura del proyecto
# -------------------------------------------------------
resource "local_file" "documentacion_infra" {
  filename = "${path.module}/infra-generada.txt"
  content  = <<-EOT
    ============================================================
    INFRAESTRUCTURA - Sistema de Gestion de Prestamo de Equipos
    SENA CTMA - ADSO - Semana 10
    ============================================================

    SERVICIOS DEFINIDOS EN DOCKER COMPOSE (compose.prod.yml):

    [web]
      Imagen base : php:8.2-apache
      Puerto      : 8080:80
      Healthcheck : curl -f http://localhost/login.php
      Restart     : unless-stopped
      Depende de  : db (service_healthy)

    [db]
      Imagen      : mysql:8.0
      Base de datos: gestion_equipos
      Volumen     : db-data (persistencia)
      Healthcheck : mysqladmin ping -h localhost
      Restart     : unless-stopped

    SECRETS:
      db_password -> ./secrets/db_password.txt

    VOLUMES:
      db-data (datos MySQL persistentes entre reinicios)

    CI/CD:
      Pipeline    : GitHub Actions (.github/workflows/pipeline-devops.yml)
      Trigger     : push a rama main
      Jobs        : validar-proyecto -> entrega-simulada

    ============================================================
    Generado con Terraform - IaC Semana 10
    ============================================================
  EOT
}

# -------------------------------------------------------
# Recurso 2: Variables de entorno documentadas
# -------------------------------------------------------
resource "local_file" "env_doc" {
  filename = "${path.module}/env-variables.txt"
  content  = <<-EOT
    VARIABLES DE ENTORNO - PrestamoEquipos
    ======================================
    DB_HOST = db          (nombre del servicio en la red Docker)
    DB_USER = root
    DB_NAME = gestion_equipos
    DB_PASS = (gestionada via Docker Secret - no expuesta en texto plano)
  EOT
}

# -------------------------------------------------------
# Outputs: archivos generados
# -------------------------------------------------------
output "archivo_infra" {
  description = "Ruta del archivo de documentacion de infraestructura generado"
  value       = local_file.documentacion_infra.filename
}

output "archivo_env" {
  description = "Ruta del archivo de variables de entorno generado"
  value       = local_file.env_doc.filename
}
