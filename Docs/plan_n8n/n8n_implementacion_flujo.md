# Documentación de Flujos en n8n — Chatbot COSMOL

Este documento detalla la arquitectura de los nodos dentro de n8n para el Chatbot de WhatsApp de COSMOL bajo el patrón **Centralizado MVC**, incluyendo la integración estética de indicadores visuales (Doble Check Azul y "Escribiendo..."), URLs dinámicas por metadatos y autenticación Bearer oficial.

---

## 1. Arquitectura Centralizada MVC

En este diseño, **n8n actúa como Proxy Orquestador de Mensajería**, mientras que el backend en PHP puro (`/api/webhook_whatsapp.php`) actúa como el **Cerebro (Controlador/Modelo)**. Toda la lógica de negocio, validaciones de deuda, menús interactivos y captura de reclamos se ejecutan en PHP.

```mermaid
sequenceDiagram
    autonumber
    actor Socio as Socio (WhatsApp)
    participant Meta as Meta Cloud API (Graph)
    participant n8n as n8n (Orquestador)
    participant PHP as Backend PHP (Cerebro)

    Socio->>Meta: Envía mensaje (texto, botón o ubicación)
    Meta-->>Socio: Doble check gris (Entregado en WhatsApp)
    Meta->>n8n: Webhook POST con payload del mensaje
    Note over n8n: Nodo 2: Valida que sea mensaje
    n8n->>Meta: POST /messages (status: "read", typing_indicator: {type: "text"})
    Meta-->>Socio: Doble Check Azul + "Escribiendo..."
    n8n->>PHP: POST /api/webhook_whatsapp.php (X-Internal-Token)
    Note over PHP: Procesa controlador, consulta DB y arma respuesta
    PHP-->>n8n: JSON { success: true, whatsapp_payload: {...} }
    Note over n8n: Nodo 4: Verifica si hay respuesta
    n8n->>Meta: POST /messages con whatsapp_payload (Bearer Auth)
    Meta-->>Socio: Entrega mensaje (Se oculta "Escribiendo...")
```

---

## 2. Indicadores Estéticos: Doble Check Azul y "Escribiendo..."

### 2.1 ¿Cómo funcionan los estados en WhatsApp?
1. **Recibido / Entregado (Doble check gris):** Se gestiona automáticamente por la infraestructura de WhatsApp en cuanto el mensaje llega a los servidores de Meta. No requiere ningún nodo ni llamada de API.
2. **Leído (Doble check azul):** Notifica al socio que su mensaje ya fue abierto. Se logra enviando a Meta `status: "read"` con el `message_id` correspondiente.
3. **Escribiendo... (Typing Indicator):** Muestra la animación de 3 puntos suspensivos ("escribiendo...") en la parte superior del chat. En la API oficial de Meta Cloud API, se envía junto con el acuse de lectura mediante `"typing_indicator": { "type": "text" }`.

### 2.2 Características Técnicas del Nodo Estético (Nodo 2.1)
- **Costo Financiero:** **$0.00 USD**. Meta no factura conversaciones ni mensajes por enviar actualizaciones de estado (`status: "read"`) ni indicadores de escritura.
- **Cancelación Automática:** Meta oculta el indicador "escribiendo..." de inmediato en cuanto se entrega la respuesta final (Nodo 5) o tras transcurrir 25 segundos.
- **Petición Unificada:** Se ejecuta en una sola llamada HTTP rápida (~150ms) en lugar de dos llamadas separadas, optimizando el tiempo de respuesta al socio.

### 2.3 Especificación del Payload hacia Meta
```json
{
  "messaging_product": "whatsapp",
  "status": "read",
  "message_id": "{{ $('2. ¿Es un mensaje válido?').item.json.body.entry[0].changes[0].value.messages[0].id }}",
  "typing_indicator": {
    "type": "text"
  }
}
```

---

## 3. Resiliencia, URLs Dinámicas y Credenciales

Para garantizar tolerancia absoluta ante errores y variaciones de línea telefónica:

1. **URL Dinámica con Respaldo Automático:**  
   Tanto en el Nodo `2.1` como en el Nodo `5`, la URL no utiliza un ID fijo que pueda desfasarse, sino que extrae dinámicamente el `phone_number_id` provisto por Meta en el webhook entrante, manteniendo como fallback el ID oficial de COSMOL (`1257228694141168`):
   ```text
   =https://graph.facebook.com/v25.0/{{ $('2. ¿Es un mensaje válido?').item.json.body.entry[0].changes[0].value.metadata?.phone_number_id || '1257228694141168' }}/messages
   ```
2. **Credenciales Bearer Unificadas (`httpBearerAuth`):**  
   Ambos nodos (`2.1` y `5`) se autentican mediante el tipo de credencial estándar `Bearer Auth` (`Bearer Auth account`) utilizando el token de usuario del sistema de Meta.
3. **Continue on Fail (`onError: "continueRegularOutput"`):**  
   En el Nodo 2.1, si Meta tarda o el socio deshabilitó confirmaciones de lectura, n8n continúa el flujo normalmente hacia PHP sin bloquear la respuesta.
4. **Reintentos en Despacho Final (`retryOnFail: true`):**  
   El Nodo 5 cuenta con `maxTries: 2` para mitigar microcortes de red en la entrega del mensaje final hacia Meta.
5. **Inmunidad de Referencias:**  
   Tanto el nodo de PHP (Nodo 3) como el de respuesta final (Nodo 5) extraen el teléfono y mensaje directamente desde `$('2. ¿Es un mensaje válido?')`, garantizando integridad de datos.

---

## 4. Archivos de Flujo Disponibles

Los archivos JSON exportables se encuentran en `Docs/plan_n8n/n8n-workflows/`:

| Archivo | Descripción |
|---|---|
| [`04_Flujo_Centralizado_MVC.json`](file:///d:/Cosmol-Chatbot/Docs/plan_n8n/n8n-workflows/04_Flujo_Centralizado_MVC.json) | **Flujo principal oficial**: Orquestador central con Doble Check Azul + "Escribiendo...", URL dinámica, `Bearer Auth` y reintentos. |
| [`04_Flujo_Centralizado_MVC_VAnterior.json`](file:///d:/Cosmol-Chatbot/Docs/plan_n8n/n8n-workflows/04_Flujo_Centralizado_MVC_VAnterior.json) | Flujo base histórico sin indicadores estéticos. |
| [`05_Cron_Sincronizador_Reportes.json`](file:///d:/Cosmol-Chatbot/Docs/plan_n8n/n8n-workflows/05_Cron_Sincronizador_Reportes.json) | Tarea programada (Schedule Trigger cada 2-5 min) para vaciar la cola de contingencia hacia `COSMOL-Reportes` (`cron_flush_reportes.php`). |
| [`06_Cron_Expirador_Sesiones.json`](file:///d:/Cosmol-Chatbot/Docs/plan_n8n/n8n-workflows/06_Cron_Expirador_Sesiones.json) | Tarea programada (Schedule Trigger cada 1 min) para cancelar subflujos inactivos (> 3 min) y expirar sesiones generales (> 10 min) (`cron_expire_sessions.php`). |

---

## 5. Instrucciones de Importación en n8n

1. Abrir la interfaz web de n8n (ej. `https://chatbot.cosmol.com.bo` o `http://localhost:5678`).
2. Ir a **Workflows** y hacer clic en **Add Workflow** (o abrir el flujo existente).
3. Abrir el menú de opciones (tres puntos `...` arriba a la derecha) y seleccionar **Import from File**.
4. Seleccionar el archivo [`04_Flujo_Centralizado_MVC.json`](file:///d:/Cosmol-Chatbot/Docs/plan_n8n/n8n-workflows/04_Flujo_Centralizado_MVC.json).
5. En los nodos `2.1` y `5`, verificar que la credencial seleccionada sea **`Bearer Auth account`** (`httpBearerAuth`).
6. En el nodo `3`, verificar que el header `X-Internal-Token` contenga el token compartido configurado en `.env`.
7. Guardar cambios (**Save**) y activar el interruptor (**Active**).

---

## 6. Monitoreo de Entregas y Diagnóstico de Errores de Meta

Meta Cloud API opera de forma asíncrona: cuando el Nodo 5 ejecuta exitosamente, Meta retorna un identificador `wamid...` (HTTP 200). Segundos después, Meta despacha un webhook con el estado final en `statuses`:

* **`delivered` / `read`:** El mensaje fue entregado y/o leído en el dispositivo del socio.
* **`failed` (Error 131042):** *"Business eligibility payment issue"* — Ocurre cuando un número registrado oficialmente no tiene configurado su país, moneda o método de pago en el Administrador Comercial de Meta. Se subsana enlazando la divisa/tarjeta en el *Billing Hub* de Meta Business Suite.
