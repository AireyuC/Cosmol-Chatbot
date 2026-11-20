# Manual de Usuario — Chatbot WhatsApp COSMOL R.L.
## Sistema de Atención Automatizada al Asociado (Fricción Cero)

> **Destinatarios:** Asociados de la Cooperativa COSMOL R.L., personal de atención al cliente y operadores de soporte institucional.  
> **Canal Oficial:** WhatsApp (+591 77606122 / Línea oficial de atención de COSMOL R.L.)  
> **Disponibilidad:** 24 horas al día, los 7 días de la semana, los 365 días del año.  
> **Costo para el Asociado:** Totalmente gratuito ($0.00 Bs. por uso del sistema).

---

## 1. ¿Qué es el Chatbot de COSMOL R.L.?

El **Chatbot de WhatsApp de COSMOL R.L.** es el asistente virtual de la Cooperativa de Servicios Públicos Montero, desarrollado para que los asociados consulten sus cuentas, paguen sus facturas, gestionen reclamos y soliciten reconexiones directamente desde su teléfono celular, sin necesidad de hacer filas ni trasladarse a las oficinas centrales.

### Resumen de Servicios Disponibles:
1. 🔎 **Consultar Deuda:** Ver el desglose detallado de facturas pendientes y montos a pagar.
2. 💳 **Pagar Facturas:** Generar un **Código QR dinámico** de cobro interbancario o ingresar al enlace web de **Multipago**.
3. 🔧 **Solicitar Reconexión:** Tramitar la rehabilitación del servicio de agua potable tras regularizar pagos.
4. 📜 **Historial:** Consultar el estado de los últimos periodos facturados.
5. 🚨 **Reclamos:** Reportar emergencias de agua potable (fugas, agua turbia) o alcantarillado sanitario (rebalses, obstrucciones) con foto y ubicación.
6. 📋 **Estado de Solicitudes:** Verificar en tiempo real el avance de reclamos y reconexiones en curso.
7. 📍 **Oficinas y Horarios:** Ubicación exacta en Google Maps y horarios de atención al público.
8. 🤝 **Hablar con un Asesor:** Enlace directo para chatear con un operador humano de atención al cliente.
9. 🔄 **Consultar otro Socio y Cerrar Sesión:** Cambiar de cuenta o finalizar la interacción de forma segura.

---

## 2. Acceso e Identificación de "Fricción Cero"

El sistema opera bajo el principio de **fricción cero**: no requiere registro de correos ni contraseñas. Tu identificador único es tu **Código de Asociado (Código Fijo)**.

```
       📱 Envía un mensaje saludando ("Hola")
                      │
                      ▼
       💬 El Bot te da la bienvenida y pide tu Código Fijo
                      │
                      ▼
       🔢 Escribes tu Código Fijo (ejemplo: 10245)
                      │
                      ▼
       ✅ El Bot valida tus datos y te presenta el Menú
```

### ¿Dónde encuentro mi Código Fijo?
Tu **Código Fijo** es el identificador de tu medidor de agua. Lo puedes ver en la parte superior derecha de tus facturas o recibos físicos de COSMOL, identificado como **"Cód. Socio"** o **"Código Fijo"** (ejemplo: `10245`).

### Reglas y Límites de Seguridad en el Acceso:
* **Formato numérico:** Escribe únicamente los dígitos de tu código (sin puntos, letras ni espacios).
* **Intentos permitidos:** Tienes un máximo de **3 intentos** para escribir tu código correctamente.
* **Bloqueo temporal por seguridad:** Si ingresas un código erróneo 3 veces seguidas, la atención se pausa por **5 minutos** para proteger la cuenta. Pasado ese tiempo, el sistema se reactiva automáticamente.
* **Límite diario por teléfono:** Por control de seguridad y prevención de abusos, un mismo número de celular puede consultar un máximo de **5 Códigos de Socio diferentes al día**.
* **Aviso de entorno de pruebas:** Durante la fase piloto, el bot emitirá un aviso informativo aclarando que las consultas de datos, deudas e historial están plenamente activas, mientras que los trámites de *Reclamos, Reconexiones y Pagos* son simulaciones de prueba que aún no se registran en el sistema central comercial (pudiendo canalizarse formalmente a través de las oficinas centrales o mediante el enlace con un asesor humano en el menú).

---

## 3. Menú Principal de Opciones

Al ingresar tu código válido, el bot te saludará con tu nombre y te mostrará el menú:

```text
¡Qué gusto saludarte, JUAN PEREZ FLORES! 👋
📌 Código Fijo: *10245*

¿En qué podemos colaborar el día de hoy? Toca el botón Mostrar Menú 👇 para elegir una opción:
[ 🔘 Mostrar Menú 👇 ]
```

Al tocar el botón **"Mostrar Menú 👇"**, verás la lista interactiva completa:

| Opción en el Menú | Acción y Propósito |
|---|---|
| **Consultar Deuda** | Ver facturas pendientes, montos y acceder a las opciones de pago (QR o Web). |
| **Solicitar Reconexión** | Iniciar trámite de reconexión tras regularizar facturas (máximo 1 factura adeudada). |
| **Historial** | Ver el listado y estado de tus últimos periodos facturados. |
| **Reclamos** | Iniciar reporte técnico (agua turbia, fugas, rebalses o alcantarillas trancadas). |
| **Estado de Solicitudes** | Consultar el estado de avance (Pendiente, En Proceso, Concluido) de tus trámites. |
| **Oficinas y horarios** | Horarios de atención y enlace a la ubicación en Google Maps de las oficinas centrales. |
| **Hablar con un asesor** | Derivación directa a WhatsApp con el personal de soporte humano de COSMOL. |
| **Consultar otro Socio** | Permite ingresar un código de medidor diferente sin salir del chat. |
| **Cerrar Sesión** | Finaliza la sesión actual y despide la atención. |

---

## 4. Guía Detallada de Cada Módulo

### 4.1 Consulta de Deudas y Modalidades de Pago

Al seleccionar **"Consultar Deuda"**, el bot consulta el sistema comercial:
* **Si tu cuenta está al día:** Te informará: *"¡Excelentes noticias! Tu cuenta se encuentra al día y no registra facturas pendientes de pago. 💧"*.
* **Si tienes facturas adeudadas:** Mostrará la cantidad de facturas por regularizar, el monto total en bolivianos (Bs.) y el desglose de cada periodo:
  ```text
  🧾 Estado de Cuenta - Facturas Pendientes
  📌 Código Fijo: 10245
  ⚠️ Facturas por regularizar: 2
  💰 Total a pagar: 180,50 Bs.

  📋 Detalle de periodos:
  1. Periodo: 08/2026 — 90,00 Bs. (Pendiente)
  2. Periodo: 09/2026 — 90,50 Bs. (Pendiente)
  ```

#### ¿Cómo realizar el pago?

1. **Opción A: Pago Directo con Código QR en WhatsApp (Recomendado):**
   * El bot te presentará el selector interactivo **"Elegir Facturas 👇"**.
   * **Regla de cobranza:** Los pagos son **acumulativos desde la factura más antigua**. Podrás elegir:
     - *Pagar 1 Factura* (la más antigua).
     - *Pagar 2 Facturas* (las dos más antiguas acumuladas).
     - *Pagar Todo* (la totalidad adeudada).
   * Al elegir la opción, el bot genera un **Código QR de cobro interbancario dinámico** con el importe exacto (válido durante **15 minutos**).
   * Guardas o haces captura del QR, abres tu aplicación bancaria móvil (banca por internet), eliges **Pago Simple / QR** y realizas la transferencia.
   * En WhatsApp presionas **"✅ Simular Pago"** (en fase de pruebas) o confirmas el pago para recibir tu **Comprobante Digital de Pago** con número de comprobante, titular, fecha y estado conciliado.

2. **Opción B: Pago Web mediante Multipago:**
   * Si prefieres pagar con tarjeta de débito o crédito vía web, utilizas el enlace directo oficial provisto por el bot:  
     👉 `https://multipago.com/service/cosmol_payment/first`

---

### 4.2 Historial de Facturación

Al tocar **"Historial"**, el bot presentará los últimos periodos registrados con el formato oficial:

```text
🧾 Historial de Facturación (Últimos periodos)
📌 Código Fijo: 10245

1. 07/2026 - 95,00 Bs. (Pagada)
2. 08/2026 - 90,00 Bs. (Impaga)
3. 09/2026 - 90,50 Bs. (Impaga)
```

* Si mantienes facturas impagas, el bot incluirá automáticamente el botón **"💳 Pagar Ahora"** para facilitarte el abono inmediato, además del botón **"🏠 Menú Principal"**.

---

### 4.3 Reporte de Reclamos Técnicos

El módulo de reclamos está diseñado para alimentar directamente la orden de trabajo de las cuadrillas de campo de COSMOL R.L. Se ejecuta en **4 pasos guiados**:

```
[Paso 1: Tipo] ──► [Paso 2: Ubicación] ──► [Paso 3: Fotografía] ──► [Paso 4: Referencias]
```

#### Paso 1: Tipo de Reclamo
Selecciona de la lista interactiva el tipo de avería:
1. **Agua Turbia:** Sedimentos o coloración anómala en el suministro.
2. **Fuga de Agua:** Fuga visible en calzada, acera o nicho del medidor.
3. **Rebalse Alcantarillado:** Aguas servidas saliendo a la vía pública.
4. **Alcantarilla Trancada:** Obstrucción en la red de desagüe sanitario.

#### Paso 2: Ubicación del Problema
El bot te preguntará dónde se ubica la avería:
* **Mi Domicilio:** Si el problema ocurre en la dirección registrada en el padrón de tu medidor.
* **Otra Ubic. (GPS):** Si la avería está en la calle o en otra zona. Envía tu ubicación actual tocando el clip 📎 o ➕ de WhatsApp y seleccionando **Ubicación en tiempo real / Ubicación actual**.

#### Paso 3: Fotografía de Evidencia
* Es obligatorio adjuntar una fotografía nítida tomada con la cámara de tu celular donde se aprecie el medidor, la fuga o el rebalse. El sistema almacena la imagen en el servidor para que los plomeros identifiquen los repuestos y herramientas requeridas antes de salir a la zona.

#### Paso 4: Referencias de la Vivienda
* Escribe un mensaje breve describiendo el lugar y puntos de referencia útiles (ejemplo: *"Casa de reja verde, portón negro, a media cuadra de la farmacia"*).

Al finalizar, recibirás un **Ticket Oficial de Reclamo** y el caso pasará a la agenda de las cuadrillas técnicas.

> [!NOTE]
> **Límites de Reclamos (Anti-Spam):**  
> * Máximo **3 reclamos al día** por código de socio.  
> * Máximo **6 reclamos al día** por número de WhatsApp.  
> * Debe transcurrir un lapso de **30 segundos** entre reclamos consecutivos.

---

### 4.4 Solicitud de Reconexión de Agua

Si tu acometida fue cortada por falta de pago y deseas la reactivación del suministro:

> [!IMPORTANT]
> **Condiciones de Negocio Obligatorias:**  
> 1. **Límite Estricto de Deuda:** Debes tener como **máximo 1 factura pendiente**. Si tu cuenta registra 2 o más facturas impagas, el bot **rechazará la solicitud automáticamente**, indicándote que debes regularizar tu saldo.  
> 2. **Trámite Único Activo:** Si ya cuentas con una orden de reconexión registrada que aún no ha sido atendida por la cuadrilla, el bot te notificará que tu solicitud ya se encuentra en agenda y **no permitirá crear una orden duplicada**.  
> 3. **Límites:** Máximo **1 solicitud de reconexión por día** y un tiempo de espera de **60 segundos** entre intentos consecutivos.

#### Pasos del Trámite de Reconexión (1 a 4):
1. **Paso 1 — Ubicación:** Confirmar si el servicio a reconectar es en tu **Domicilio Registrado** o si enviarás la **Ubicación GPS**.
2. **Paso 2 — Tipo de Reconexión:** Seleccionar de la lista el motivo o tipo de corte:
   * *Corte normal:* Corte de llave sin retiro de medidor.
   * *Con medidor:* Se retiró el medidor físico.
   * *Con material:* Requiere reemplazo de accesorios o llave de paso.
   * *Otros:* Cualquier otra situación de corte técnico.
3. **Paso 3 — Fotografía del Medidor:** Enviar una fotografía clara del nicho o caja de corte para verificar que el acceso esté despejado.
4. **Paso 4 — Referencias:** Escribir referencias visuales de la fachada para el técnico de cuadrilla.

Al completar el flujo, se emitirá tu **Ticket de Reconexión Programada**.

---

### 4.5 Consulta del Estado de Solicitudes y Reclamos

Al seleccionar **"Estado de Solicitudes"**, el bot consulta en Informix y te desglosa los últimos 3 reclamos técnicos y las últimas 3 órdenes de reconexión de tu cuenta:

* **Simbología de Estados:**
  * 🟡 **PENDIENTE:** Orden registrada en espera de asignación de cuadrilla.
  * 🔵 **EN PROCESO / ASIGNADO:** La cuadrilla técnica tiene la orden en ruta de trabajo.
  * 🟢 **CONCLUIDO / ATENDIDO / RECONECTADO:** Trabajo completado satisfactoriamente en campo.
  * 🔴 **CANCELADO / RECHAZADO:** Solicitud desestimada por duplicidad o improcedencia.

---

### 4.6 Oficinas, Horarios y Ubicación en Mapa

Al tocar **"Oficinas y horarios"**, el bot te proveerá la información institucional oficial:
* **Oficina Central:** Calle Isaías Parada, entre calle Santa Cruz y calle Ballivián (Montero, Santa Cruz).
* **Horarios de Atención al Público:**
  * Lunes a Viernes:
    - **Mañanas:** 08:00 AM a 12:00 PM
    - **Tardes:** 14:00 PM a 18:00 PM
* **Enlace a Google Maps:** Acceso en un toque a la ubicación exacta de las oficinas centrales:  
  👉 `https://www.google.com/maps?q=-17.338790,-63.256831`

---

### 4.7 Hablar con un Asesor Humano

Si tienes una consulta comercial compleja o necesitas asistencia especial:
* Toca **"Hablar con un asesor"**.
* El bot te proporcionará el enlace oficial directo para iniciar un chat con el personal de soporte de COSMOL:  
  👉 `https://wa.me/59161555507` (Línea de soporte al cliente).

---

### 4.8 Consultar otro Socio y Cerrar Sesión

* **Consultar otro Socio:** Si administras más de un inmueble o medidor, esta opción borra la sesión actual y te solicita de inmediato el nuevo Código Fijo, sin tener que esperar que el bot se desconecte.
* **Cerrar Sesión:** Cierra tu sesión de inmediato y te envía un mensaje de despedida cordial:  
  *"¡Gracias por utilizar nuestro servicio! 👋 Tu sesión ha sido cerrada correctamente..."*.

---

## 5. Reglas de Inactividad y Timeouts Automáticos

Para garantizar la privacidad y mantener el servidor ágil:

1. **Cancelación de trámites a medias (3 minutos):**  
   Si iniciaste un Reclamo o una Reconexión y dejas de enviar datos durante **3 minutos**, el bot cancelará automáticamente el trámite y te enviará un aviso:  
   *"Cancelamos el trámite anterior debido a que transcurrieron más de 3 minutos sin respuesta. Puedes volver a iniciarlo cuando gustes desde el menú principal."*  
   *(Cada vez que envías un dato en el trámite, este temporizador se reinicia a 0).*
2. **Cierre de sesión por inactividad (10 minutos):**  
   Si te encuentras en el Menú Principal y transcurren **10 minutos** sin enviar ningún mensaje, la sesión se cerrará automáticamente. Para volver a consultar, solo debes escribir tu Código Fijo.

---

> **Cooperativa de Servicios Públicos Montero "COSMOL" R.L.**  
> *Montero, Santa Cruz — Bolivia.*
