# Manual Técnico de Arquitectura y Flujos del Sistema — Chatbot COSMOL R.L.

> **Documento de Ingeniería y Operaciones:** Especificación técnica integral, máquina de estados finitos (FSM), diagramas de secuencia, **diagramas de actividades UML**, endpoints y modelos de persistencia del Chatbot oficial de la Cooperativa **COSMOL R.L.**  
> **Versión del Sistema:** 2.0.0 (Producción)  
> **Compatibilidad Estricta:** PHP 7.3 Vanilla, n8n v1 Self-Hosted, Caddy Proxy SSL, PostgreSQL 16 Alpine, Meta WhatsApp Cloud API v25.0, Sistema Central SAI (IBM Informix).

---

## 1. Topología General y Pipeline de Mensajería

El sistema opera bajo un patrón **MVC Centralizado y Desacoplado**, donde **n8n** actúa como middleware de orquestación perimetral y el backend en **PHP 7.3** ejecuta la totalidad de la lógica de negocio, persistencia de estados y validación de reglas financieras.

```mermaid
flowchart TD
    subgraph Cliente["Canal Oficial"]
        A["Socio (WhatsApp Smartphone)"]
    end

    subgraph Perimetro["Perímetro y Enrutamiento"]
        B["Meta WhatsApp Cloud API (Graph v25.0)"]
        C["Proxy Inverso Caddy (SSL Auto)"]
    end

    subgraph Middleware["Orquestador n8n (Contenerizado)"]
        D["Filtro de Ruido (IF Mensaje Válido)"]
        E["Check Azul + Typing ('Escribiendo...')"]
        F["HTTP Request a PHP Backend"]
        G["Despacho Final a Meta Graph API"]
    end

    subgraph BackendPHP["Backend API (PHP 7.3 Apache)"]
        H["bootstrap.php (CORS, Token, RateLimit)"]
        I["WebhookKernel (Desempaquetado)"]
        J["SessionService & MaintenanceGuard"]
        K["FlowRouter & Manejadores de Flujo"]
    end

    subgraph Persistencia["Capa de Datos e Integraciones"]
        L[("PostgreSQL 16: chat_session & cola_reportes")]
        M["API Central SAI (IBM Informix)"]
        N["API COSMOL-Reportes (Dashboard)"]
    end

    A <-->|Mensajes HTTPS| B
    B -->|Webhook POST :443| C
    C -->|Proxy HTTP :5678| D
    D -->|Status Read + Typing| B
    D -->|Payload Interno| F
    F -->|POST /api/webhook_whatsapp.php| H
    H --> I --> J --> K
    K <-->|Estados & Buffer| L
    K <-->|Socios & Facturas| M
    K -.->|Auditoría Async| N
    K -->|whatsapp_payload JSON| F
    F --> G -->|POST /messages| B
```

---

## 2. Ciclo de Vida HTTP de la Petición

### 2.1 Diagrama de Secuencia de la Petición
```mermaid
sequenceDiagram
    autonumber
    participant N8N as n8n Orquestador
    participant BOOT as bootstrap.php
    participant KERNEL as WebhookKernel
    participant SESSION as SessionService
    participant ROUTER as FlowRouter
    participant SAI as Repositorio SAI / DB
    participant META as PlantillasWhatsApp

    N8N->>BOOT: POST /api/webhook_whatsapp.php (Header: X-Internal-Token)
    Note over BOOT: Valida Token, IP RateLimit y CORS
    BOOT->>KERNEL: handle(telefono, tipo_mensaje, contenido)
    KERNEL->>SESSION: processSessionState(telefono, contenido)
    SESSION-->>KERNEL: [estado_actual, codigo_socio, intentos, context_data]
    KERNEL->>ROUTER: route(estado_actual, telefono, tipo, contenido, ...)
    ROUTER->>SAI: Consulta reglas de negocio o datos del socio
    SAI-->>ROUTER: Datos validados
    ROUTER->>META: Construye JSON estructurado para WhatsApp
    META-->>ROUTER: Array whatsapp_payload
    ROUTER-->>KERNEL: Respuesta formateada
    KERNEL-->>N8N: HTTP 200 { success: true, whatsapp_payload: { ... } }
```

### 2.2 Diagrama de Actividades: Procesamiento HTTP y Núcleo
```mermaid
flowchart TD
    Start(("● Inicio")) --> RecibirHTTP["Recibir petición HTTP POST en webhook_whatsapp.php"]
    RecibirHTTP --> ValidarHeaders["bootstrap.php: Validar CORS y Header X-Internal-Token"]
    
    ValidarHeaders --> CheckToken{"¿Token Válido?"}
    CheckToken -->|No| Err401["Responder HTTP 401 Unauthorized"] --> FinError1(("◎ Fin"))
    CheckToken -->|Sí| EvalRateLimit["RateLimiter::check(IP)"]
    
    EvalRateLimit --> CheckRate{"¿Límite excedido?"}
    CheckRate -->|Sí| Err429["Responder HTTP 429 Too Many Requests"] --> FinError2(("◎ Fin"))
    CheckRate -->|No| Desempacar["WebhookKernel::handle(): Extraer telefono, tipo_mensaje, contenido"]
    
    Desempacar --> CheckMantenimiento{"¿MaintenanceGuard activo?"}
    CheckMantenimiento -->|Sí| RespMantenimiento["PlantillaSistema::mantenimientoGlobal()"] --> EnviarResp
    CheckMantenimiento -->|No| ConsultarSesion["SessionService::processSessionState()"]
    
    ConsultarSesion --> Ruteo["FlowRouter::route(estado, telefono, tipo, contenido, ...)"]
    Ruteo --> EjecutarAction["Ejecutar Manejador o Acción de Menú"]
    EjecutarAction --> ConsultarDatos["Consultar Repositorio SAI (Informix) o PostgreSQL"]
    ConsultarDatos --> ConstruirPlantilla["Construir JSON con PlantillasWhatsApp"]
    ConstruirPlantilla --> EnviarResp["Retornar HTTP 200 { success: true, whatsapp_payload: { ... } }"]
    EnviarResp --> FinExito(("◎ Fin"))
```

---

## 3. Flujo 1: Autenticación de Fricción Cero y Control de Reintentos

* **Manejador:** [`App\Presentacion\Flows\Manejadores\AuthFlowHandler`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/Manejadores/AuthFlowHandler.php)
* **Estado FSM Inicial:** `AWAITING_CODE`
* **Transiciones Posibles:** `IN_MENU` (éxito) | `BLOCKED` (3 fallos) | `AWAITING_CODE` (reintento)

### 3.1 Diagrama de Estados FSM
```mermaid
stateDiagram-v2
    [*] --> AWAITING_CODE: Mensaje inicial de bienvenida
    AWAITING_CODE --> Validando: Socio envía texto

    state Validando {
        [*] --> CheckNumeric: ¿Es número?
        CheckNumeric --> CheckSAI: Sí -> Valida en SAI
        CheckNumeric --> CodigoInvalido: No -> Formato no válido
        CheckSAI --> SocioValido: Código existe en SAI
        CheckSAI --> CodigoInvalido: No existe en SAI
    }

    SocioValido --> CheckLimiteDiario: Evalúa política de seguridad
    CheckLimiteDiario --> IN_MENU: Cuentas consultadas hoy <= 5
    CheckLimiteDiario --> AWAITING_CODE: > 5 cuentas por teléfono (Alerta)

    CodigoInvalido --> IncrementaIntentos: intentos++
    IncrementaIntentos --> AWAITING_CODE: intentos < 3
    IncrementaIntentos --> BLOCKED: intentos >= 3 (Bloqueo 5 min)
    BLOCKED --> AWAITING_CODE: Expiración 300 segundos
```

### 3.2 Diagrama de Actividades: Flujo de Autenticación
```mermaid
flowchart TD
    InicioAuth(("● Entrada")) --> MensajeRecibido["Socio envía mensaje en estado AWAITING_CODE"]
    MensajeRecibido --> EsTexto{"¿Tipo de mensaje es texto plano?"}
    
    EsTexto -->|No| IncFallosNoTexto["intentos++"] --> EvalBloqueo
    EsTexto -->|Sí| EsNumero{"¿Contenido es numérico?"}
    
    EsNumero -->|No| PrimerIntento{"¿intentos == 0?"}
    PrimerIntento -->|Sí| AdvDesarrollo["Enviar advertencia FEATURE_ADVERTENCIA_DESARROLLO (si activa)"] --> SaludoPedirCod["Enviar PlantillaSocio::saludo()"] --> IncFallos1["intentos = 1"] --> ActualizarSesionFallo
    PrimerIntento -->|No| IncFallosTxt["intentos++"] --> PlantillaCodInvalido["Generar PlantillaSistema::codigoInvalido()"] --> EvalBloqueo
    
    EsNumero -->|Sí| ValidarSAI["SocioService::validarSocio(codigo) contra SAI"]
    ValidarSAI --> SocioExiste{"¿Código existe y es válido?"}
    
    SocioExiste -->|No| IncFallosSAI["intentos++"] --> PlantillaCodInvalido
    SocioExiste -->|Sí| LimiteCuentas{"¿Teléfono consultó <= 5 socios hoy?"}
    
    LimiteCuentas -->|No| WarnLimiteCuentas["PlantillaSistema::advertenciaLimiteCuentasPorTelefono(5)"] --> FinAuthError(("◎ Fin"))
    LimiteCuentas -->|Sí| LoginExitoso["Actualizar sesión: estado = 'IN_MENU', intentos = 0, guardar nombre"]
    LoginExitoso --> AuditoriaAcceso["ConsultaAuditService::registrarAcceso(socio, nombre, telefono)"]
    AuditoriaAcceso --> GenerarMenu["PlantillaSocio::menuPrincipal(codigo, nombre)"]
    GenerarMenu --> FinAuthExito(("◎ Fin"))

    EvalBloqueo{"¿intentos >= 3?"}
    EvalBloqueo -->|Sí| BloquearSesion["SessionService marca estado = 'BLOCKED' (300 segundos)"] --> MsgBloqueo["PlantillaSistema::bloqueado()"] --> FinBloqueado(("◎ Fin"))
    EvalBloqueo -->|No| ActualizarSesionFallo["Actualizar chat_session con nuevos intentos"] --> RetornarMsg["Enviar mensaje de código inválido"] --> FinReintento(("◎ Fin"))
```

---

## 4. Flujo 2: Menú Principal y Despacho de Acciones

* **Manejador:** [`App\Presentacion\Flows\Manejadores\MenuFlowHandler`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/Manejadores/MenuFlowHandler.php)
* **Plantilla:** [`App\Presentacion\PlantillasWhatsApp\PlantillaSocio::menuPrincipal`](file:///d:/Cosmol-Chatbot/app/Presentacion/PlantillasWhatsApp/PlantillaSocio.php)

### 4.1 Diagrama de Actividades: Despachador de Acciones del Menú
```mermaid
flowchart TD
    InicioMenu(("● Entrada")) --> RecibirOpcion["Socio envía mensaje en estado IN_MENU"]
    RecibirOpcion --> EsInteractivo{"¿Es mensaje interactivo (botón/lista)?"}
    
    EsInteractivo -->|No| ReenviarMenu["Enviar PlantillaSocio::menuPrincipal con aviso de opción inválida"] --> FinMenuReenvio(("◎ Fin"))
    EsInteractivo -->|Sí| ExtraerAccion["Extraer ID del payload de la acción"]
    
    ExtraerAccion --> SwitchAccion{"Evaluar ID de Acción"}
    
    SwitchAccion -->|MENU_PAGAR_<cod>| ActPagar["Invocar PagarAction::execute()"] --> FinMenu(("◎ Fin"))
    SwitchAccion -->|MENU_RECONEXION| ActReconexion["Invocar ReconexionAction::execute()"] --> FinMenu
    SwitchAccion -->|MENU_HISTORIAL| ActHistorial["Invocar HistorialAction::execute()"] --> FinMenu
    SwitchAccion -->|MENU_RECLAMOS| ActReclamos["Invocar ReclamoAction::execute()"] --> FinMenu
    SwitchAccion -->|MENU_ESTADO_TRAMITES| ActEstado["Invocar EstadoTramitesAction::execute()"] --> FinMenu
    SwitchAccion -->|MENU_OFICINAS| ActOficinas["Invocar InfoAction -> Información y Google Maps"] --> FinMenu
    SwitchAccion -->|MENU_AGENTE| ActAgente["Invocar InfoAction -> Enlace directo WhatsApp (+591 61555507)"] --> FinMenu
    SwitchAccion -->|MENU_CAMBIAR_CODIGO| ActCambiar["Resetear sesión a AWAITING_CODE y solicitar nuevo código"] --> FinMenu
    SwitchAccion -->|MENU_CERRAR_SESION| ActCerrar["Resetear sesión y emitir despedida cordial"] --> FinMenu
    SwitchAccion -->|MENU_PRINCIPAL_VOLVER| ActVolver["Re-renderizar menú principal interactivo"] --> FinMenu
```

---

## 5. Flujo 3: Consulta de Deudas y Módulo de Cobranza QR

* **Manejadores:** [`PagarAction`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/MenuActions/PagarAction.php) y `MenuFlowHandler`
* **Plantillas:** [`PlantillaFactura`](file:///d:/Cosmol-Chatbot/app/Presentacion/PlantillasWhatsApp/PlantillaFactura.php) y [`PlantillaPago`](file:///d:/Cosmol-Chatbot/app/Presentacion/PlantillasWhatsApp/PlantillaPago.php)
* **Auditoría:** `ConsultaAuditService::registrarConsultaDeuda` e `id_tipo = 9` para confirmación de pagos QR.

### 5.1 Diagrama de Secuencia de Consulta y Pago QR
```mermaid
sequenceDiagram
    autonumber
    actor Socio as Socio
    participant Bot as PagarAction / MenuFlowHandler
    participant Fact as FacturacionService
    participant SAI as Repositorio SAI Informix
    participant Cola as PostgreSQL (cola_reportes)

    Socio->>Bot: Selecciona "Consultar Deuda"
    Bot->>Fact: obtenerDeudas(codigoSocio)
    Fact->>SAI: GET /api-consultas/socios/{cod}/deudas
    SAI-->>Fact: Listado de facturas impagas
    Bot->>Cola: Registra auditoría de consulta de deuda (id_tipo = 1)

    alt Sin facturas adeudadas (cantidad == 0)
        Bot-->>Socio: Plantilla "¡Cuenta al día!" + Botón Volver
    else Con facturas y FEATURE_PAGO_QR == true
        Bot-->>Socio: PlantillaPago::selectorFacturas (Desglose individual + Lista interactiva)
        Note over Socio, Bot: Regla: No se puede pagar saltado (opciones acumulativas)
        Socio->>Bot: Selecciona "Pagar X Facturas" (PAGO_SELEC_{cant}_{cod})
        Bot-->>Socio: PlantillaPago::mostrarQrPago (QR imagen dinámico, validez 15 min)
        Socio->>Bot: Clic en "✅ Simular Pago" (PAGO_CONFIRMAR_{cant}_{cod})
        Bot->>Cola: INSERT INTO cola_reportes (id_socio, id_tipo=9, payload_pago)
        Bot-->>Socio: PlantillaPago::pagoExitoso (Comprobante digital #REC-MOCK-...)
    else Con facturas y FEATURE_PAGO_QR == false (Fallback pasarela web)
        Bot-->>Socio: PlantillaFactura::listaDeudas (Desglose + Enlace a Multipago)
    end
```

### 5.2 Diagrama de Actividades: Consulta y Pago de Facturas
```mermaid
flowchart TD
    InicioPago(("● Inicio")) --> ClicDeuda["Socio selecciona 'Consultar Deuda'"]
    ClicDeuda --> ConsultarSAI["FacturacionService::obtenerDeudas(codigo)"]
    ConsultarSAI --> RegistrarConsultaAud["AuditService::registrarConsultaDeuda (id_tipo = 1)"]
    RegistrarConsultaAud --> TieneDeuda{"¿Tiene facturas pendientes?"}
    
    TieneDeuda -->|No| CuentaAlDia["Generar PlantillaFactura: '¡Cuenta al día y sin deudas!' con botón volver"] --> FinPagoAlDia(("◎ Fin"))
    TieneDeuda -->|Sí| CheckPagoQR{"¿FEATURE_PAGO_QR == true?"}
    
    CheckPagoQR -->|No| FlujoWeb["PlantillaFactura::listaDeudas: Desglose + Enlace Multipago"] --> FinPagoWeb(("◎ Fin"))
    CheckPagoQR -->|Sí| SelectorAcumulativo["PlantillaPago::selectorFacturas: Desglose individual + Lista acumulativa (PAGO_SELEC_N)"]
    
    SelectorAcumulativo --> EsperarSeleccion["Socio elige cantidad acumulada de facturas"]
    EsperarSeleccion --> GenerarQR["Calcular monto acumulado y generar QR dinámico institucional"]
    GenerarQR --> MostrarQRPantalla["PlantillaPago::mostrarQrPago: Imagen QR + Validez 15 min + Botones"]
    
    MostrarQRPantalla --> DecisionSocio{"¿Acción del Socio?"}
    DecisionSocio -->|Cancelar y Volver| VolverMenu["Re-mostrar Menú Principal"] --> FinCancelPago(("◎ Fin"))
    DecisionSocio -->|Confirmar Pago| ConfirmarTransaccion["MenuFlowHandler::handleConfirmacion()"]
    
    ConfirmarTransaccion --> EncolarAuditoriaPago["INSERT INTO cola_reportes (id_tipo = 9, payload_pago, estado='PENDIENTE')"]
    EncolarAuditoriaPago --> EmitirComprobante["PlantillaPago::pagoExitoso: Emite Comprobante Digital #REC-MOCK-... y botón Volver"]
    EmitirComprobante --> FinPagoExitoso(("◎ Fin"))
```

---

## 6. Flujo 4: Subflujo Guiado de Registro de Reclamos

* **Manejador:** [`ReclamoFlowHandler`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/Manejadores/ReclamoFlowHandler.php) y [`ReclamoAction`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/MenuActions/ReclamoAction.php)
* **Controles Anti-Spam:**
  - `MAX_RECLAMOS_POR_SOCIO = 3` (máx. 3 reclamos diarios por socio)
  - `MAX_RECLAMOS_POR_TELEFONO = 6` (máx. 6 diarios por WhatsApp)
  - `COOLDOWN_SECONDS = 30` (30 segundos entre reclamos consecutivos)

### 6.1 Diagrama de Actividades: Flujo Guiado de Reclamos (Pasos 1 a 4)
```mermaid
flowchart TD
    InicioRec(("● Inicio")) --> ClicReclamos["Socio selecciona 'Reclamos'"]
    ClicReclamos --> ValidarSpamSocio{"¿Socio tiene >= 3 reclamos hoy?"}
    
    ValidarSpamSocio -->|Sí| WarnSpamSocio["PlantillaReclamo::advertenciaLimiteReclamos(3)"] --> FinRecError(("◎ Fin"))
    ValidarSpamSocio -->|No| ValidarSpamTel{"¿Teléfono tiene >= 6 reclamos hoy?"}
    
    ValidarSpamTel -->|Sí| WarnSpamTel["PlantillaReclamo::advertenciaLimiteGlobalTelefono(6)"] --> FinRecError
    ValidarSpamTel -->|No| ValidarCooldown{"¿Cooldown activo (< 30s)?"}
    
    ValidarCooldown -->|Sí| WarnCooldown["PlantillaReclamo::advertenciaCooldownReclamo(segundos)"] --> FinRecError
    ValidarCooldown -->|No| Paso1["Paso 1: PlantillaReclamo::menuReclamos (4 tipos oficiales)"]
    
    Paso1 --> SelecTipo["Socio selecciona tipo: Agua turbia, Fuga, Rebalse o Trancado"]
    SelecTipo --> GuardarTipo["Guardar id_tipo y descripción en context_data"]
    GuardarTipo --> Paso2["Paso 2: AWAITING_RECLAMO_TIPO_UBICACION (Preguntar Domicilio vs GPS)"]
    
    Paso2 --> OpcionUbicacion{"¿Dónde es la avería?"}
    OpcionUbicacion -->|Mi Domicilio| ObtenerDir["Cargar dirección registrada de padrón en context_data"] --> Paso3
    OpcionUbicacion -->|Otra Ubic. GPS| SolicitarGPS["Estado AWAITING_RECLAMO_GPS: Solicitar ubicación nativa WhatsApp"]
    
    SolicitarGPS --> RecibirGPS["Socio envía mensaje de ubicación con latitud y longitud"]
    RecibirGPS --> ValidarCoords{"¿Coordenadas válidas?"}
    ValidarCoords -->|No| ReenviarGPS["Re-solicitar ubicación válida"] --> SolicitarGPS
    ValidarCoords -->|Sí| GuardarCoords["Guardar coordenadas en context_data"] --> Paso3
    
    Paso3["Paso 3: AWAITING_RECLAMO_PHOTO (Solicitar foto de evidencia obligatoria)"]
    Paso3 --> RecibirMedia["Socio envía imagen con media_id"]
    RecibirMedia --> EsImagen{"¿Es formato de imagen?"}
    EsImagen -->|No (Texto)| ReenviarFoto["PlantillaReclamo::fotoRequerida()"] --> Paso3
    EsImagen -->|Sí| DescargarFoto["WhatsAppMediaService descarga foto a public/uploads/reclamos/"]
    
    DescargarFoto --> Paso4["Paso 4: AWAITING_RECLAMO_GLOSA (Solicitar referencias de la vivienda)"]
    Paso4 --> RecibirGlosa["Socio escribe referencias y observaciones de fachada"]
    
    RecibirGlosa --> RegistrarBD["ReclamoService registra en SAI / PostgreSQL"]
    RegistrarBD --> EncolarReporte["Encolar evento en cola_reportes (id_tipo = 2, estado = 'PENDIENTE')"]
    EncolarReporte --> ActualizarSesion["Restablecer sesión a estado = 'IN_MENU'"]
    ActualizarSesion --> EmitirTicket["PlantillaReclamo::confirmacionExitosa(ticket)"]
    EmitirTicket --> FinRecExito(("◎ Fin"))
```

---

## 7. Flujo 5: Subflujo de Solicitud de Reconexión de Agua

* **Manejador:** [`ReconexionFlowHandler`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/Manejadores/ReconexionFlowHandler.php) y [`ReconexionAction`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/MenuActions/ReconexionAction.php)
* **Reglas de Negocio:**
  - `MAX_FACTURAS_MORA = 1`: Bloqueo si la cuenta adeuda $\ge 2$ facturas (`deudaExcedida`).
  - **Candado de Trámite Único:** `tieneReconexionPendiente()` rechaza solicitudes si ya hay una en curso (`reconexionPendiente`).
  - `MAX_RECONEXIONES_POR_SOCIO = 1`: Máximo 1 solicitud por socio al día.
  - `COOLDOWN_SECONDS = 60`: 60 segundos mínimos entre intentos.

### 7.1 Diagrama de Secuencia de Reconexión
```mermaid
sequenceDiagram
    autonumber
    actor Socio as Socio
    participant Bot as ReconexionAction / Handler
    participant Fact as FacturacionService
    participant RecServ as ReconexionService
    participant SAI as Repositorio SAI Informix
    participant Media as WhatsAppMediaService
    participant Cola as cola_reportes

    Socio->>Bot: Selecciona "Solicitar Reconexión"
    Bot->>RecServ: tieneReconexionPendiente(codigoSocio)
    alt Ya tiene solicitud activa
        RecServ-->>Bot: true
        Bot-->>Socio: Rechazo: Solicitud ya en curso (acudir a oficina si precisa)
    else Sin solicitud previa
        Bot->>Fact: obtenerDeudas(codigoSocio)
        alt Facturas adeudadas > 1
            Fact-->>Bot: 2 o más facturas impagas
            Bot-->>Socio: Rechazo: "Regularización de cuenta requerida (máx. 1 fac)"
        else Cumple condición (<= 1 factura)
            Bot->>Bot: Estado -> AWAITING_RECONEXION_TIPO_UBICACION (Paso 1)
            Bot-->>Socio: ¿Domicilio registrado o GPS?
            Socio->>Bot: Confirma ubicación
            Bot->>Bot: Estado -> AWAITING_RECONEXION_TYPE (Paso 2)
            Bot-->>Socio: Muestra catálogo (Corte normal, Con medidor, Con material, Otros)
            Socio->>Bot: Selecciona tipo
            Bot->>Bot: Estado -> AWAITING_RECONEXION_PHOTO (Paso 3)
            Bot-->>Socio: Solicita foto obligatoria del medidor/caja
            Socio->>Bot: Envía imagen
            Bot->>Media: Descarga y aloja en /uploads/reconexiones/
            Bot->>Bot: Estado -> AWAITING_RECONEXION_GLOSA (Paso 4)
            Bot-->>Socio: Solicita referencias de la fachada
            Socio->>Bot: Envía descripción
            Bot->>SAI: Registra orden de reconexión
            Bot->>Cola: INSERT INTO cola_reportes (id_tipo = 3)
            Bot-->>Socio: Ticket #REC-XXXX programado y retorno a IN_MENU
        end
    end
```

### 7.2 Diagrama de Actividades: Flujo de Reconexión y Verificación de Mora
```mermaid
flowchart TD
    InicioRecx(("● Inicio")) --> ClicReconexion["Socio selecciona 'Solicitar Reconexión'"]
    ClicReconexion --> CheckOrdenActiva{"¿Tiene reconexión activa en curso?"}
    
    CheckOrdenActiva -->|Sí| RechazoDuplicado["PlantillaReconexion::reconexionPendiente(): Ya tiene trámite en curso"] --> FinRecxError(("◎ Fin"))
    CheckOrdenActiva -->|No| ConsultarDeuda["FacturacionService::obtenerDeudas(codigo)"]
    
    ConsultarDeuda --> CheckMora{"¿Facturas pendientes > 1?"}
    CheckMora -->|Sí| RechazoMora["PlantillaReconexion::deudaExcedida(): Requiere regularizar cuenta (máx. 1 fac)"] --> FinRecxError
    CheckMora -->|No| CheckLimiteRecx{"¿Supera 1 reconexión hoy o cooldown 60s?"}
    
    CheckLimiteRecx -->|Sí| WarnLimiteRecx["PlantillaReconexion::advertenciaLimiteReconexiones()"] --> FinRecxError
    CheckLimiteRecx -->|No| Paso1["Paso 1: AWAITING_RECONEXION_TIPO_UBICACION (Preguntar Domicilio vs GPS)"]
    
    Paso1 --> UbicacionElegida{"¿Ubicación seleccionada?"}
    UbicacionElegida -->|Mi Domicilio| GuardarDir["Asignar dirección del padrón en context_data"] --> Paso2
    UbicacionElegida -->|Otra Ubic. GPS| PedirGPS["Estado AWAITING_RECONEXION_GPS: Enviar ubicación nativa WhatsApp"]
    PedirGPS --> RecibirGPSRecx["Socio envía coordenadas GPS"] --> GuardarGPS["Guardar coordenadas en context_data"] --> Paso2
    
    Paso2["Paso 2: AWAITING_RECONEXION_TYPE (Presentar catálogo: Corte normal, Con medidor, Con material, Otros)"]
    Paso2 --> ElegirTipoCorte["Socio selecciona tipo de reconexión"] --> GuardarTipoCorte["Guardar id_tipo_reconexion en context_data"]
    
    GuardarTipoCorte --> Paso3["Paso 3: AWAITING_RECONEXION_PHOTO (Solicitar foto obligatoria del medidor)"]
    Paso3 --> RecibirFotoRecx["Socio adjunta imagen"]
    RecibirFotoRecx --> EsFotoValida{"¿Es imagen?"}
    EsFotoValida -->|No| RePedirFoto["PlantillaReconexion::fotoRequerida()"] --> Paso3
    EsFotoValida -->|Sí| DescargarFotoRecx["WhatsAppMediaService descarga foto a public/uploads/reconexiones/"]
    
    DescargarFotoRecx --> Paso4["Paso 4: AWAITING_RECONEXION_GLOSA (Solicitar referencias de la vivienda)"]
    Paso4 --> RecibirGlosaRecx["Socio envía referencias escritas"]
    
    RecibirGlosaRecx --> RegistrarOrdenSAI["ReconexionService registra orden técnica en SAI / PostgreSQL"]
    RegistrarOrdenSAI --> EncolarAuditoriaRecx["INSERT INTO cola_reportes (id_tipo = 3, estado = 'PENDIENTE')"]
    EncolarAuditoriaRecx --> ResetSesionRecx["Restablecer sesión a estado = 'IN_MENU'"]
    ResetSesionRecx --> EmitirTicketRecx["PlantillaReconexion::confirmacionExitosa(ticket)"]
    EmitirTicketRecx --> FinRecxExito(("◎ Fin"))
```

---

## 8. Flujo 6: Historial de Facturas y Estado de Solicitudes

* **Manejadores:** [`HistorialAction`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/MenuActions/HistorialAction.php) y [`EstadoTramitesAction`](file:///d:/Cosmol-Chatbot/app/Presentacion/Flows/MenuActions/EstadoTramitesAction.php)

### 8.1 Diagrama de Actividades: Consultas de Historial y Estado de Solicitudes
```mermaid
flowchart TD
    InicioConsulta(("● Inicio")) --> SeleccionMenu{"¿Qué opción seleccionó el socio?"}
    
    subgraph Historial["Módulo de Historial de Facturación"]
        SeleccionMenu -->|MENU_HISTORIAL| ConsultarHistorial["FacturacionService::obtenerHistorial(codigo)"]
        ConsultarHistorial --> RegistrarAudHist["AuditService::registrarConsultaHistorial()"]
        RegistrarAudHist --> FormatearHistorial["Formatear periodos: '1. 08/2026 - 90,00 Bs. (Estado)'"]
        FormatearHistorial --> TieneImpagas{"¿Tiene facturas pendientes?"}
        TieneImpagas -->|Sí| BotonPagar["Adjuntar botón interactivo: [💳 Pagar Ahora] + [🏠 Menú Principal]"]
        TieneImpagas -->|No| BotonSoloMenu["Adjuntar botón: [🏠 Menú Principal]"]
        BotonPagar --> DespacharHistorial["PlantillaFactura::historialFacturas()"]
        BotonSoloMenu --> DespacharHistorial
    end

    subgraph EstadoTramites["Módulo de Estado de Solicitudes"]
        SeleccionMenu -->|MENU_ESTADO_TRAMITES| ConsultarTramitesSAI["Consultar últimos 3 reclamos y 3 reconexiones en SAI"]
        ConsultarTramitesSAI --> RegistrarAudEstado["AuditService::registrarConsultaEstado()"]
        RegistrarAudEstado --> AsignarSimbologia["Asignar emojis según estado: 🟡 Pendiente, 🔵 En Proceso, 🟢 Concluido, 🔴 Cancelado"]
        AsignarSimbologia --> ArmarMensajeEstado["PlantillaSocio::estadoSolicitudes: Detalle de Tickets #ID, descripciones y fechas"]
    end

    DespacharHistorial --> FinConsulta(("◎ Fin"))
    ArmarMensajeEstado --> FinConsulta
```

---

## 9. Flujo 7: Tarea Programada de Expiración de Sesiones y Subflujos

* **Endpoint:** [`public/api/cron_expire_sessions.php`](file:///d:/Cosmol-Chatbot/public/api/cron_expire_sessions.php)
* **Workflow n8n:** `06_Cron_Expirador_Sesiones.json` (Frecuencia: Cada 1 minuto)
* **Servicio:** [`App\Modules\Session\ExpiracionService`](file:///d:/Cosmol-Chatbot/app/Modules/Session/ExpiracionService.php)

### 9.1 Diagrama de Actividades: Expiración Programada de Subflujos y Sesiones
```mermaid
flowchart TD
    InicioCron(("● Disparo")) --> Trigger1Min["n8n Schedule Trigger ejecuta POST /api/cron_expire_sessions.php"]
    Trigger1Min --> ValidarHeaderCron["Validar Header X-Internal-Token"]
    
    ValidarHeaderCron --> TokenValidoCron{"¿Token Válido?"}
    TokenValidoCron -->|No| Resp401Cron["HTTP 401 Unauthorized"] --> FinCronErr(("◎ Fin"))
    TokenValidoCron -->|Sí| Fase1["Fase 1: ExpiracionService::expirarSubflujosInactivos()"]
    
    subgraph SubflujosInactivos["Evaluación de Subflujos (> 180 segundos)"]
        Fase1 --> QuerySubflujos["SELECT * FROM chat_session WHERE estado IN ('AWAITING_RECLAMO_%', 'AWAITING_RECONEXION_%') AND (NOW() - subflujo_iniciado_at) > 180s"]
        QuerySubflujos --> HaySubflujos{"¿Hay subflujos inactivos?"}
        HaySubflujos -->|No| Fase2
        HaySubflujos -->|Sí| LoopSubflujos["Iterar cada subflujo inactivo"]
        LoopSubflujos --> ResetSubflujo["UPDATE chat_session SET estado = 'IN_MENU', subflujo_iniciado_at = NULL"]
        ResetSubflujo --> NotificarWhatsApp["WhatsAppSenderService envía: 'Cancelamos el trámite anterior por inactividad (> 3 min)...'"]
        NotificarWhatsApp --> ContarSubflujo["subflujos_expirados++"] --> LoopSubflujos
    end

    subgraph SesionesGenerales["Evaluación de Sesiones Generales (> 600 segundos)"]
        Fase2["Fase 2: ExpiracionService::expirarSesionesInactivas()"] --> QuerySesiones["SELECT * FROM chat_session WHERE estado != 'AWAITING_CODE' AND (NOW() - updated_at) > 600s"]
        QuerySesiones --> HaySesiones{"¿Hay sesiones inactivas?"}
        HaySesiones -->|No| ResponderJSON
        HaySesiones -->|Sí| ResetSesiones["UPDATE chat_session SET estado = 'AWAITING_CODE', codigo_socio = NULL, context_data = '{}'"]
        ResetSesiones --> ContarSesiones["sesiones_expiradas = total_actualizadas"]
    end

    ResponderJSON["Retornar HTTP 200 { success: true, subflujos_expirados: N, sesiones_expiradas: M }"] --> FinCronOk(("◎ Fin"))
```

---

## 10. Flujo 8: Vaciado Resiliente hacia COSMOL-Reportes

* **Endpoint:** [`public/api/cron_flush_reportes.php`](file:///d:/Cosmol-Chatbot/public/api/cron_flush_reportes.php)
* **Workflow n8n:** `05_Cron_Sincronizador_Reportes.json` (Frecuencia: Cada 2 a 5 minutos)
* **Tabla de Contingencia:** `cola_reportes` en PostgreSQL

### 10.1 Diagrama de Actividades: Buffer Resiliente y Despacho por Lotes
```mermaid
flowchart TD
    InicioBuffer(("● Evento")) --> EventoGenerado["Evento de negocio registrado (Acceso, Consulta, Reclamo, Reconexión, Pago QR)"]
    EventoGenerado --> DespachoDirecto["ClienteApiReportes intenta HTTP POST directo a REPORTES_API_URL (Timeout 2s)"]
    
    DespachoDirecto --> DirectoExitoso{"¿Responde HTTP 200/201?"}
    DirectoExitoso -->|Sí| FinDirecto(("◎ Fin"))
    DirectoExitoso -->|No (Falla/Timeout)| EncolarLocal["INSERT INTO cola_reportes (id_socio, id_tipo, payload, estado = 'PENDIENTE', intentos = 0)"]
    EncolarLocal --> FinBufferLocal(("◎ Buffer"))

    subgraph TareaCron["Vaciador Programado (Cada 2 a 5 minutos)"]
        DisparoCronFlush["n8n Schedule Trigger ejecuta POST /api/cron_flush_reportes.php"] --> QueryLote["SELECT * FROM cola_reportes WHERE estado = 'PENDIENTE' ORDER BY id ASC LIMIT 50"]
        QueryLote --> HayPendientes{"¿Hay registros pendientes?"}
        HayPendientes -->|No| RespSinPendientes["Retornar HTTP 200 { procesados: 0 }"] --> FinFlush(("◎ Fin"))
        HayPendientes -->|Sí| IterarLote["Iterar registros y despachar en lote a API COSMOL-Reportes"]
        
        IterarLote --> LoteExitoso{"¿Envío a Reportes exitoso?"}
        LoteExitoso -->|Sí| MarcarEnviado["UPDATE cola_reportes SET estado = 'ENVIADO', enviado_at = NOW() WHERE id IN (...)"] --> ResumenOK["Retornar HTTP 200 con total procesados"] --> FinFlush
        LoteExitoso -->|No| IncIntentos["UPDATE cola_reportes SET intentos = intentos + 1, ultimo_error = msg WHERE id IN (...)"] --> ResumenErr["Retornar HTTP 500 con detalle del fallo"] --> FinFlush
    end
```

---

## 11. Catálogo FSM y Modelo Físico de Persistencia

### 11.1 Matriz de Estados de Sesión (`chat_session.estado`)

| Estado FSM | Contexto Requerido | Evento de Entrada Esperado | Siguiente Transición | Timeout Inactividad |
|---|---|---|---|---|
| `AWAITING_CODE` | Ninguno | Texto con Código Fijo válido | `IN_MENU` | N/A (Sesión cerrada) |
| `IN_MENU` | `codigo_socio`, `nombre_socio` | Selección de botón o lista | Dependiente de la acción | **10 minutos** (Pasa a `AWAITING_CODE`) |
| `AWAITING_RECLAMO_TIPO_UBICACION` | `id_tipo_reclamo` | Botón: Domicilio o GPS | `AWAITING_RECLAMO_PHOTO` o `GPS` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECLAMO_GPS` | `id_tipo_reclamo` | Ubicación nativa de WhatsApp | `AWAITING_RECLAMO_PHOTO` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECLAMO_PHOTO` | Tipo y Ubicación | Fotografía (imagen con `media_id`) | `AWAITING_RECLAMO_GLOSA` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECLAMO_GLOSA` | Tipo, Ubicación y Foto | Texto con referencias | `IN_MENU` (Fin de flujo) | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECONEXION_TIPO_UBICACION` | Facturas validadas ($\le 1$) | Botón: Domicilio o GPS | `AWAITING_RECONEXION_TYPE` o `GPS` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECONEXION_TYPE` | Ubicación confirmada | Selección de tipo de corte | `AWAITING_RECONEXION_PHOTO` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECONEXION_GPS` | Ubicación requerida | Ubicación nativa de WhatsApp | `AWAITING_RECONEXION_TYPE` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECONEXION_PHOTO` | Ubicación y Tipo | Fotografía del medidor | `AWAITING_RECONEXION_GLOSA` | **3 minutos** (Pasa a `IN_MENU`) |
| `AWAITING_RECONEXION_GLOSA` | Ubicación, Tipo y Foto | Texto con referencias | `IN_MENU` (Fin de flujo) | **3 minutos** (Pasa a `IN_MENU`) |
| `BLOCKED` | Contador de reintentos | Expiración de tiempo | `AWAITING_CODE` | **5 minutos** (Desbloqueo automático) |

### 11.2 Estructura DDL en PostgreSQL 16 Alpine

```sql
-- Tabla 1: Persistencia de Sesiones y Máquina de Estados
CREATE TABLE chat_session (
    telefono VARCHAR(20) PRIMARY KEY,
    codigo_socio INT NULL,
    estado VARCHAR(50) NOT NULL DEFAULT 'AWAITING_CODE',
    intentos_fallidos INT DEFAULT 0,
    ultimo_intento_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    subflujo_iniciado_at TIMESTAMP WITH TIME ZONE NULL,
    context_data JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_chat_session_estado ON chat_session (estado);
CREATE INDEX idx_chat_session_updated_at ON chat_session (updated_at);
CREATE INDEX idx_chat_session_subflujo_iniciado_at ON chat_session (subflujo_iniciado_at) WHERE subflujo_iniciado_at IS NOT NULL;

-- Tabla 2: Buffer Resiliente y Auditoría (COSMOL-Reportes)
CREATE TABLE cola_reportes (
    id SERIAL PRIMARY KEY,
    id_socio INT NOT NULL,
    id_tipo INT NOT NULL,  -- 1: Consulta Deuda, 2: Reclamo, 3: Reconexión, 9: Pago QR
    estado VARCHAR(20) DEFAULT 'PENDIENTE',
    payload JSONB NOT NULL,
    intentos INT DEFAULT 0,
    ultimo_error TEXT NULL,
    creado_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    enviado_at TIMESTAMP WITH TIME ZONE NULL
);

CREATE INDEX idx_cola_reportes_estado ON cola_reportes (estado);
CREATE INDEX idx_cola_reportes_creado_at ON cola_reportes (creado_at);
```

---

> **Departamento de Sistemas y Tecnologías de la Información**  
> **Cooperativa COSMOL R.L.** — Montero, Santa Cruz, Bolivia.
