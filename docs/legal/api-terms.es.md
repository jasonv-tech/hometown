# Términos de Servicio de la API de Estimaciones

Versión: 2026-10-18

Vigencia: 2026-10-18

Hometown Workforce, LLC, 296 Beauvoir Rd, Biloxi, MS 39531, EE. UU. Contacto: <legal@hometownworkforce.com>

La versión en inglés prevalece. Esta versión en español se ofrece por conveniencia (Sección 31.6).

## 1. Sobre estos Términos

1.1. Estos Términos de Servicio de la API de Estimaciones (los "Términos") son un contrato entre Hometown Workforce, LLC ("Hometown", "nosotros") y el Cliente. El "Cliente" ("tú") es la empresa que abre una cuenta de desarrollador.

1.2. Estos Términos cubren la API de Estimaciones en <https://api.wfskills.com/v1>, el portal de desarrolladores y la documentación en <https://developers.wfskills.com>. También cubren el sandbox, los SDK y el código de ejemplo que publicamos, y el complemento Registros. En conjunto, todo esto es el "Servicio".

1.3. Estos Términos incluyen, por referencia, el Acuerdo de Tratamiento de Datos en <https://myhomet.com/legal/dpa/es> (el "DPA") y la lista de subencargados en <https://myhomet.com/legal/subprocessors>. También incluyen la Lista de Precios y la Documentación. En conjunto forman el "Acuerdo".

1.4. Aceptas el Acuerdo cuando una persona autorizada marca la casilla de aceptación y hace clic en el botón del portal de desarrolladores. Registramos la versión aceptada, la fecha y hora, el usuario que aceptó y la dirección IP.

1.5. El Servicio es solo para empresas. La persona que acepta confirma que tiene facultades para obligar a la empresa. No uses el Servicio con fines personales, familiares o domésticos.

1.6. Los Términos de Servicio de Hometown Workforce para el sitio web y las aplicaciones móviles no aplican al Servicio.

## 2. Definiciones

2.1. "Llave de API" significa una credencial secreta del Servicio. Las llaves de prueba empiezan con `hw_test_`. Las llaves en vivo empiezan con `hw_live_`.

2.2. "Créditos" significa las unidades prepagadas que consumen las solicitudes en vivo, según la Lista de Precios.

2.3. "Datos del Cliente" significa la Entrada, la Salida y los Registros.

2.4. "Documentación" significa las guías, la referencia y las políticas en <https://developers.wfskills.com>.

2.5. "Cliente Final" significa la persona o empresa a la que prestas servicios y cuyos datos envías al Servicio.

2.6. "Entrada" significa el texto, las fotos, las direcciones, los mensajes y otros datos que envías al Servicio.

2.7. "Salida" significa las estimaciones, alcances, pasos, precios y otros resultados que el Servicio te devuelve.

2.8. "Datos Personales" significa información sobre una persona física identificada o identificable.

2.9. "Lista de Precios" significa los precios, paquetes, planes y asignaciones que muestra el portal de desarrolladores en la sección de facturación. También incluye los Créditos que consume cada tipo de solicitud, según indica la Documentación.

2.10. "Registros" significa los datos que guardas con el complemento Registros.

2.11. "Datos de Uso" significa metadatos sobre tu uso del Servicio, como número de solicitudes, rutas, códigos de estado, latencia, Créditos usados y códigos de error. Los Datos de Uso no incluyen el contenido de la Entrada, la Salida ni los Registros.

2.12. "Tu Aplicación" significa el software o servicio en el que usas el Servicio.

## 3. Cuenta y llaves de API

3.1. Debes dar información de cuenta, facturación y fiscal exacta y mantenerla al día.

3.2. Una llave en vivo requiere un correo verificado, un teléfono y una contraseña en la cuenta, y un método de pago guardado mediante Stripe.

3.3. Mantén en secreto las llaves de API. Úsalas solo en servidores que tú controles. No las pongas en aplicaciones móviles, navegadores ni repositorios de código públicos.

3.4. Eres responsable de todo uso de tus llaves hasta que las revoques. Si una llave queda expuesta, revoca o rota la llave de inmediato en el portal y avísanos.

3.5. Solo guardamos un hash de cada llave. No podemos mostrar una llave otra vez después de crearla.

3.6. No comprarás, venderás, prestarás ni compartirás llaves de API con terceros.

3.7. Eres responsable de las personas a quienes das acceso a tu cuenta. Recomendamos la autenticación de dos factores para cada usuario.

## 4. Modo de prueba y modo en vivo

4.1. Las llaves de prueba devuelven respuestas de ejemplo de un sandbox fijo. Las solicitudes de prueba no llaman a un modelo de IA y no consumen Créditos.

4.2. Las respuestas del sandbox son ejemplos. No son estimaciones. No las muestres a Clientes Finales como estimaciones.

4.3. No envíes Datos Personales reales en modo de prueba. Si lo haces, el DPA les aplica.

4.4. Las llaves en vivo producen estimaciones reales y consumen Créditos.

4.5. La Lista de Precios puede ofrecer una asignación mensual gratuita de Créditos en vivo. En ese caso, la asignación requiere un correo verificado, un teléfono en la cuenta y un método de pago guardado. Los Créditos gratuitos vencen al final de cada mes calendario. Podemos cambiar o terminar la asignación gratuita con 30 días de aviso.

## 5. Licencia de uso del Servicio

5.1. Sujeto al Acuerdo, te otorgamos durante la vigencia un derecho no exclusivo e intransferible para usar el Servicio. Ese derecho también cubre integrar el Servicio en Tu Aplicación y poner la Salida a disposición de tus Clientes Finales.

5.2. Tus contratistas pueden usar el Servicio solo para ti y conforme al Acuerdo. Tú respondes por ellos.

5.3. Los SDK y el código de ejemplo se licencian según el archivo de licencia de cada paquete. Si un paquete no tiene archivo de licencia, aplican estos Términos.

5.4. Nos reservamos todos los derechos que el Acuerdo no otorga.

## 6. Uso aceptable

No harás, ni permitirás que nadie haga, lo siguiente:

6.1. violar la ley o los derechos de otros;

6.2. extraer, rastrear o recolectar datos de myhomet.com o wfskills.com (incluidos su directorio, mercado y páginas de servicios) o de cualquier otro sitio de Hometown. La única excepción es el uso de la API como se documenta;

6.3. usar el Servicio o cualquier Salida para desarrollar, entrenar, ajustar o mejorar un modelo de IA o un conjunto de datos de precios. Lo mismo aplica a un servicio que compita con el Servicio;

6.4. aplicar ingeniería inversa al Servicio, o intentar extraer sus instrucciones, modelos, tablas de tarifas o ponderaciones. Esto no aplica cuando la ley lo permita a pesar de esta restricción;

6.5. revender el Servicio u ofrecerlo a terceros como API independiente o de marca blanca sin nuestro consentimiento por escrito. Incorporar la Salida en Tu Aplicación está permitido;

6.6. evadir límites de uso, topes, listas de IP permitidas, moderación o controles de seguridad, o abrir varias cuentas para obtener más Créditos gratuitos;

6.7. escanear, sondear o probar la seguridad del Servicio sin nuestro permiso por escrito, o interferir con el Servicio;

6.8. enviar malware o código dañino;

6.9. enviar datos de salud, genéticos o biométricos, números de identificación oficial, o números de tarjetas de pago o de cuentas bancarias. Tampoco enviar datos sobre origen racial o étnico, religión, vida sexual o antecedentes penales, ni datos de menores de 16 años;

6.10. enviar imágenes de personas cuando el trabajo pueda mostrarse sin ellas, o cualquier contenido sexual que involucre a menores. Reportamos ese contenido a las autoridades;

6.11. usar el Servicio para servicios ilícitos, entre ellos:
  (a) trabajos en el hogar que requieren una licencia que tú o tus contratistas no tienen;
  (b) precios engañosos, ofertas de señuelo o fraude, incluido el fraude de seguros;
  (c) fijación de precios o colusión en licitaciones con competidores;
  (d) decisiones de precio o de servicio basadas en una característica protegida;
  (e) mensajes a Clientes Finales que violen leyes de telemercadeo, correo no deseado o privacidad;

6.12. presentar la Salida como una cotización vinculante, un avalúo, un ajuste de seguro, una opinión de ingeniería o una opinión de cumplimiento de reglamentos. Tampoco presentarla como el trabajo de un profesional con licencia. Se exceptúa el caso en que una persona calificada la haya revisado y la ley lo permita;

6.13. usar el Servicio desde un país sancionado o para una parte restringida (Sección 27);

6.14. crear cuentas por medios automatizados o falsear tu identidad.

## 7. Estimaciones con IA

7.1. Un sistema automatizado produce la Salida. Usa modelos de IA y tablas de tarifas regionales. La Salida puede ser incorrecta, incompleta o desactualizada.

7.2. La Salida se basa solo en la Entrada. El sistema no puede ver condiciones ocultas, reglamentos locales ni el sitio real.

7.3. La Salida es una ayuda. No es una cotización vinculante, una oferta, un avalúo ni asesoría profesional. La empresa que hace el trabajo fija el precio y el alcance finales después de revisar el trabajo.

7.4. Debes revisar la Salida antes de usarla o mostrarla a alguien. Eres responsable de los precios y las cotizaciones que das, y de las leyes que les aplican.

7.5. Cuando la ley lo exija, debes informar a los Clientes Finales que interactúan con IA o que el contenido fue generado por IA. Toda estimación en vivo que devuelve el Servicio está generada por IA.

7.6. La Salida puede no ser única. Otros clientes pueden recibir una Salida parecida para una Entrada parecida.

7.7. Revisamos la Entrada con moderación automatizada. El Servicio puede rechazar una solicitud. Una solicitud rechazada se cobra solo como indica la Lista de Precios.

## 8. Datos del Cliente y privacidad

8.1. Eres dueño de los Datos del Cliente. Nos otorgas una licencia mundial, no exclusiva y sin regalías para alojar, copiar, transmitir y tratar los Datos del Cliente. Esta licencia cubre solo prestar, proteger y dar soporte al Servicio, prevenir abusos, cumplir la ley y lo demás que el DPA permita.

8.2. Para los Datos Personales incluidos en los Datos del Cliente, tú eres el responsable y nosotros somos tu encargado. Si actúas por cuenta de otra empresa, tú eres el encargado y nosotros somos tu subencargado. El DPA rige este tratamiento.

8.3. Somos responsables independientes de los datos de cuenta, facturación, autenticación, seguridad y de los Datos de Uso. Nuestros avisos de privacidad describen ese tratamiento.

8.4. Eres responsable de contar con una base legal, dar los avisos y obtener los consentimientos antes de enviarnos datos. Esto incluye fotos y el tratamiento de datos por proveedores de IA en los Estados Unidos.

8.5. Eres responsable de atender las solicitudes de tus Clientes Finales. El Servicio te da herramientas para hacerlo (Sección 8.7).

8.6. Conservamos los datos durante los siguientes plazos:
  (a) los cuerpos de solicitudes y respuestas, y las entradas y salidas de estimaciones: el plazo de retención que fijes, de 0 a 30 días. El valor predeterminado es 30 días;
  (b) las fotos: nunca se guardan. Solo guardamos el hash SHA-256, el tipo de archivo y el tamaño de cada imagen;
  (c) el texto que el Servicio arma y envía al modelo de IA: nunca se guarda;
  (d) los metadatos de solicitudes sin contenido (ruta, código de estado, Créditos, latencia y un hash de la dirección IP): 13 meses. Los guardamos para facturación, seguridad y disputas;
  (e) los resultados de idempotencia: 24 horas;
  (f) los Registros: hasta que los borres, o según las Secciones 10.6 y 26;
  (g) los respaldos: hasta 7 días después del borrado en los sistemas en operación.

8.7. Puedes borrar una estimación con `DELETE /v1/estimates/{id}`. Puedes fijar la retención en 0 días. Puedes exportar o borrar los Registros.

8.8. Enviamos la Entrada al proveedor de IA indicado en la lista de subencargados. Le pedimos a ese proveedor que no guarde las solicitudes. Según sus términos de API, ese proveedor no usa los datos de la API para entrenar sus modelos. Puede conservar las solicitudes hasta 30 días, solo para vigilar abusos.

## 9. Nuestros compromisos sobre tus datos

9.1. No usaremos los Datos del Cliente para entrenar ni ajustar ningún modelo de IA, propio o de terceros.

9.2. No usaremos los Datos del Cliente, tu Información Confidencial ni los Datos de Uso que te identifiquen para:
  (a) crear o comercializar un producto que copie Tu Aplicación;
  (b) contactar o captar a tus Clientes Finales, incluso a través de nuestro mercado;
  (c) vender o compartir datos con terceros.

9.3. Podemos usar los Datos de Uso para operar, facturar, proteger y mejorar el Servicio y para fijar la ponderación de los Créditos. También podemos usar estadísticas agregadas que no te identifiquen a ti ni a ninguna persona. Esas estadísticas no deben incluir el contenido de la Entrada, la Salida ni los Registros.

9.4. Nuestro personal accede a los Datos del Cliente solo para dar el soporte que pidas, investigar abusos o incidentes de seguridad, o cumplir la ley.

9.5. Si una autoridad nos pide Datos del Cliente, te avisaremos antes de entregarlos, salvo que la ley lo prohíba. Entregaremos solo lo que la ley exija.

## 10. Complemento Registros

10.1. El complemento Registros es una suscripción de pago opcional. Te permite guardar registros de Clientes Finales (nombre, teléfono, correo, dirección y notas) y otras colecciones mediante `/v1/customers` y `/v1/records`.

10.2. Ciframos los campos de teléfono y correo a nivel de aplicación con AES-256.

10.3. Tú decides qué guardar. Debes tener el derecho legal de guardarlo. Tratamos los Registros como tu encargado conforme al DPA.

10.4. La Lista de Precios indica la cuota incluida y el precio de los registros adicionales. Medimos el máximo diario de registros activos de cada mes.

10.5. Puedes exportar los Registros en JSON en cualquier momento. Puedes borrar un registro o todos.

10.6. Si el complemento termina, las llaves con alcances de Registros responden 403. Conservamos los Registros 30 días para que puedas reactivar o exportar. Después los borramos.

10.7. El complemento Registros no es un respaldo. Guarda tu propia copia de los datos que necesites.

## 11. Créditos, planes y facturación

11.1. Los precios están en la Lista de Precios en USD, EUR, GBP y MXN. Tu moneda queda fija cuando creamos tu perfil de facturación.

11.2. Los pagos pasan por Stripe Checkout y Stripe Billing. Stripe trata los datos de la tarjeta. No recibimos números completos de tarjeta.

11.3. Cada tipo de solicitud en vivo consume la cantidad de Créditos que indica la Lista de Precios. El Servicio reserva Créditos cuando una solicitud empieza y los cobra cuando responde. Si una solicitud falla por un error de nuestro lado, liberamos los Créditos.

11.4. Los paquetes de Créditos vencen 12 meses después de la compra, salvo que la Lista de Precios indique un plazo mayor. Los Créditos incluidos en un plan vencen al final del periodo de facturación. Los Créditos gratuitos vencen al final del mes calendario. Gastamos primero los Créditos que vencen antes.

11.5. Los Créditos no tienen valor en efectivo. No son dinero ni valor almacenado. No se pueden transferir ni canjear por efectivo.

11.6. Un plan mensual se renueva cada mes hasta que lo canceles en el portal. La cancelación surte efecto al final del periodo en curso. Facturamos al cierre el uso que exceda los Créditos incluidos, al precio medido.

11.7. La recarga automática es opcional. Al activarla, nos autorizas a cobrar a tu método de pago guardado cada vez que tu saldo baje de tu umbral. Cada cargo es por el paquete que elegiste. Puedes desactivarla en cualquier momento.

11.8. Puedes fijar un tope mensual de gasto. Al alcanzarlo, las solicitudes en vivo responden 402 `monthly_cap_reached` y no se cobran. El tope se reinicia el primer día del mes en la zona horaria de tu cuenta.

11.9. Damos 30 días de aviso antes de subir el precio de un plan o del complemento. También damos ese aviso antes de cambiar los Créditos por tipo de solicitud o reducir la asignación gratuita. Los precios nuevos de paquetes aplican solo a compras futuras.

11.10. Las facturas y los recibos están disponibles en el portal.

11.11. Debes presentar cualquier disputa de facturación dentro de los 60 días siguientes al cargo.

11.12. Cuando el uso de una llave parece inusual, te avisamos por correo y por webhook. En el portal de desarrolladores eliges si esa llave también se pausa. Lo eliges por separado para las llaves de prueba y para las llaves en vivo. De forma predeterminada, las llaves de prueba se pausan y las llaves en vivo no. Puedes reanudar una llave pausada en el portal.

## 12. Impuestos

12.1. Los precios no incluyen impuestos. Donde estamos registrados, calculamos y cobramos impuesto sobre ventas, IVA o GST con Stripe Tax, según tu domicilio de facturación y tu identificación fiscal.

12.2. Cuando aplica la inversión del sujeto pasivo o la autoliquidación, tú enteras el impuesto. Esto incluye las compras empresariales en la Unión Europea y el Reino Unido. También incluye el IVA por importación de servicios en México mientras no estemos registrados allí. La factura indica cuándo aplica.

12.3. Si la ley te obliga a retener impuestos de un pago a nosotros, aumentarás el pago para que recibamos el monto completo. Esto no aplica cuando un tratado fiscal reduce la retención y nos entregas los documentos.

12.4. Eres responsable de los impuestos que resulten de información fiscal incorrecta que nos des.

## 13. Pagos fallidos

13.1. Si un pago falla, tu cuenta queda con pago vencido. Te avisamos y Stripe reintenta el cobro.

13.2. Mientras la cuenta tiene pago vencido, la API sigue funcionando.

13.3. Si el pago falla tres veces en 14 días, suspendemos el acceso de la cuenta a la API. Lo restablecemos cuando pagas la factura pendiente.

13.4. Si disputas un cargo con tu banco (contracargo), podemos suspender la cuenta hasta que se resuelva la disputa.

## 14. Reembolsos

14.1. Los Créditos prepagados y las cuotas de suscripción no son reembolsables, salvo:
  (a) cuando la ley exige un reembolso;
  (b) cuando cometimos un error de facturación;
  (c) cuando terminamos el Acuerdo sin causa o descontinuamos el Servicio (Secciones 16.7 y 25.3);
  (d) cuando terminas el Acuerdo porque rechazas un cambio conforme a la Sección 17.5, o te opones a un subencargado conforme al DPA;
  (e) cuando terminas el Acuerdo por un incumplimiento grave nuestro que no corregimos.

14.2. En los casos (c), (d) y (e), reembolsamos los Créditos pagados no usados y no vencidos. También reembolsamos la parte no usada de las cuotas prepagadas de planes y complementos.

14.3. Reembolsamos al método de pago original y en la moneda original. Nunca reembolsamos Créditos gratuitos o promocionales.

## 15. Límites de uso

15.1. La Documentación indica los límites por minuto, por día y por llave, y los límites de tamaño. Las respuestas informan los límites en encabezados. Una solicitud que excede un límite responde 429.

15.2. Puedes pedir límites más altos.

15.3. Podemos bajar los límites de una cuenta por poco tiempo para proteger el Servicio ante una emergencia. Te diremos el motivo.

15.4. Damos 30 días de aviso antes de bajar los límites predeterminados, salvo en una emergencia.

## 16. Cambios al Servicio, versiones y retiros

16.1. La API usa `/v1` y un encabezado de fecha `Hometown-Version`. Tu cuenta queda fijada en la versión vigente cuando creaste tu primera llave. Puedes elegir otra versión en cada solicitud.

16.2. Podemos hacer cambios compatibles en cualquier momento. Estos incluyen endpoints nuevos, campos opcionales nuevos, campos nuevos en las respuestas y códigos de error nuevos. La Documentación define qué cambio rompe la compatibilidad.

16.3. Damos al menos 90 días de aviso antes de romper la compatibilidad o de retirar una versión, un endpoint o una función. Enviamos el aviso por correo al dueño de la cuenta y al contacto de facturación, y lo publicamos en el registro de cambios. Mantenemos cada versión al menos 12 meses después de su publicación.

16.4. Podemos dar un aviso más corto solo cuando debamos corregir una vulnerabilidad de seguridad, cumplir la ley o una orden, o reemplazar a un subencargado. Esto último aplica cuando el subencargado dejó de funcionar sin darnos aviso suficiente. En esos casos damos todo el aviso que podemos y explicamos el motivo.

16.5. Las funciones marcadas como beta pueden cambiar o terminar sin el aviso de la Sección 16.3.

16.6. Podemos cambiar los modelos de IA y las tablas de tarifas del Servicio para mantener o mejorar las estimaciones. Esto no rompe la compatibilidad si el contrato de la API no cambia. La Salida puede variar después de ese cambio. Anotamos los cambios de modelo en el registro de cambios.

16.7. Si descontinuamos el Servicio, damos al menos 90 días de aviso y el reembolso de la Sección 14.2.

## 17. Cambios a estos Términos

17.1. Podemos actualizar el Acuerdo. Publicamos cada versión con su fecha y conservamos las versiones anteriores, que entregamos a solicitud. Enviamos un correo al dueño de la cuenta y al contacto de facturación.

17.2. Para un cambio importante que te perjudique, damos al menos 60 días de aviso antes de que surta efecto.

17.3. Un cambio exigido por la ley o por seguridad puede surtir efecto antes. Los demás cambios surten efecto en la fecha que indique la versión nueva. Los cambios de subencargados siguen el DPA.

17.4. Para seguir usando llaves en vivo después de que surta efecto una versión nueva, el dueño de la cuenta debe aceptarla en el portal. Hasta que la aceptes, te aplica la versión anterior. Si no la has aceptado 30 días después de su entrada en vigor, las solicitudes en vivo responden 403 `terms_not_accepted` hasta que la aceptes. Las llaves de prueba siguen funcionando y tus datos se conservan.

17.5. Si no estás de acuerdo con un cambio, puedes terminar el Acuerdo antes de que el cambio surta efecto. También puedes terminarlo antes de que tus llaves en vivo dejen de funcionar. En ese caso recibes el reembolso de la Sección 14.2.

17.6. Un cambio no aplica a una disputa que surgió antes de su entrada en vigor.

## 18. Propiedad intelectual

18.1. Somos dueños del Servicio, la Documentación, nuestros modelos, instrucciones y tablas de tarifas, y los Datos de Uso. No recibes más derechos que los del Acuerdo.

18.2. Entre tú y nosotros, tú eres dueño de la Salida. Te cedemos los derechos que tengamos sobre la Salida. La Sección 7.6 sigue aplicando, y no garantizamos que la Salida pueda protegerse por ley.

18.3. Si nos envías comentarios, podemos usarlos sin ninguna obligación hacia ti.

18.4. Puedes decir que Tu Aplicación usa el Servicio. Puedes usar nuestros nombres y logotipos solo según nuestras guías de marca.

18.5. No te nombraremos como cliente sin tu permiso por escrito.

## 19. Confidencialidad

19.1. "Información Confidencial" significa la información no pública que una parte da a la otra y que una persona razonable trataría como confidencial. Esto incluye los Datos del Cliente, las Llaves de API, los precios no públicos y la información de seguridad.

19.2. La información no es confidencial si es pública sin culpa de quien la recibe. Tampoco lo es si quien la recibe ya la conocía, la recibió lícitamente de otro o la desarrolló de forma independiente.

19.3. Cada parte usará la Información Confidencial de la otra solo para el Acuerdo, y la protegerá al menos con un cuidado razonable.

19.4. Cada parte revelará la Información Confidencial de la otra solo a su personal, contratistas y asesores que la necesiten y estén obligados a guardar confidencialidad.

19.5. Una parte puede revelar Información Confidencial cuando la ley lo exija. Dará aviso previo cuando la ley lo permita.

19.6. Estas obligaciones duran 5 años después de que termine el Acuerdo, y mientras un secreto comercial siga siéndolo.

## 20. Seguridad

20.1. Mantenemos las medidas de seguridad del Anexo II del DPA.

20.2. Tú proteges tus sistemas, tus llaves y tus secretos de webhook, y verificas las firmas de los webhooks.

20.3. Te notificamos una violación de datos personales según el DPA.

20.4. Reporta los problemas de seguridad a <legal@hometownworkforce.com>.

## 21. Garantías y exclusiones

21.1. Cada parte confirma que tiene facultades para celebrar el Acuerdo y que cumplirá las leyes que le aplican.

21.2. Garantizamos que el Servicio en vivo de pago funcionará sustancialmente como lo describe la Documentación. Si no es así, avísanos dentro de 30 días. Tu recurso es que corrijamos el problema o devolvamos los Créditos de las solicitudes afectadas.

21.3. Garantizas que tienes los derechos, avisos y consentimientos necesarios para los Datos del Cliente que envías.

21.4. **Salvo lo que indica la Sección 21, el Servicio y la Salida se ofrecen "tal cual" y "según disponibilidad". Lo mismo aplica al sandbox, a los Créditos gratuitos y a las funciones beta. Excluimos toda otra garantía, incluidas las de comerciabilidad, idoneidad para un fin particular, titularidad, no infracción y exactitud. No garantizamos que la Salida sea correcta o completa, ni que el Servicio funcione sin interrupciones o sin errores. No hay acuerdo de nivel de servicio salvo que firmemos uno contigo.**

## 22. Limitación de responsabilidad

**Lee esta sección con atención. Limita la responsabilidad de cada parte.**

22.1. Ninguna parte responde por daños indirectos, incidentales, especiales, consecuenciales o punitivos, ni por pérdida de utilidades, ingresos, prestigio o datos. Esto aplica aunque se le haya advertido de su posibilidad.

22.2. La responsabilidad total de cada parte por todas las reclamaciones del Acuerdo se limita a la cantidad mayor entre:
  (a) los montos que nos pagaste por el Servicio en los 12 meses anteriores al hecho que originó la responsabilidad; y
  (b) 100 dólares estadounidenses.

22.3. Las Secciones 22.1 y 22.2 no limitan:
  (a) tus obligaciones de pago;
  (b) las obligaciones de indemnización de cualquiera de las partes;
  (c) tu incumplimiento de la Sección 5 o de la Sección 6;
  (d) la responsabilidad por negligencia grave, dolo o fraude;
  (e) la responsabilidad que la ley no permite limitar.

22.4. Ambas partes son empresas. Los precios reflejan esta distribución de riesgos.

22.5. El DPA está sujeto a esta Sección, salvo cuando las Cláusulas Contractuales Tipo o la ley exijan otra cosa.

## 23. Indemnización

23.1. Te defenderemos frente a una reclamación de un tercero que alegue que el Servicio infringe una patente, un derecho de autor o una marca. Lo mismo aplica si la reclamación alega que el Servicio se apropia indebidamente de un secreto comercial. Esto cubre la infracción o la apropiación en los Estados Unidos, la Unión Europea, el Reino Unido o México. Pagaremos los daños y costos que se te condene a pagar, o el acuerdo que aceptemos.
  (a) Esto no cubre reclamaciones causadas por la Salida, los Datos del Cliente, software de terceros o tus modificaciones. Tampoco cubre las causadas por combinaciones con elementos que no proporcionamos, por Créditos gratuitos o por funciones beta.
  (b) Para resolver esa reclamación, podemos obtener para ti el derecho de seguir usando el Servicio, o modificarlo para que ya no infrinja. También podemos terminar la parte afectada y reembolsar los montos prepagados no usados.

23.2. Nos defenderás frente a reclamaciones de terceros que surjan de:
  (a) los Datos del Cliente, incluida la falta de derechos o consentimientos de tu parte;
  (b) Tu Aplicación y tu relación con los Clientes Finales, incluidos los precios y cotizaciones que das y el trabajo realizado;
  (c) tu incumplimiento de la Sección 6 o de la ley.
Pagarás los daños y costos a los que seamos condenados, o el acuerdo que aceptes.

23.3. La parte que pide la defensa debe avisar a la otra con prontitud, dejarle el control de la defensa y cooperar. Ninguna parte puede llegar a un acuerdo que admita culpa de la otra sin su consentimiento.

23.4. La Sección 23 es el único recurso frente a reclamaciones de terceros por propiedad intelectual.

## 24. Suspensión

24.1. Podemos suspender todo o parte del Servicio, como una llave o solo el modo en vivo, si:
  (a) la ley o una orden lo exige;
  (b) hay una emergencia de seguridad o una amenaza al Servicio o a terceros;
  (c) incumples gravemente la Sección 6;
  (d) los pagos fallan como describe la Sección 13;
  (e) aplica la Sección 27;
  (f) el uso muestra fraude, o anomalías ante las que elegiste pausar;
  (g) no aceptaste los términos actualizados en el plazo de la Sección 17.4.

24.2. Mantenemos una suspensión tan limitada y breve como sea posible. Te avisamos antes de suspender cuando podemos y, si no, justo después, con el motivo. Restablecemos el acceso con prontitud cuando se resuelve la causa.

24.3. Una suspensión no es una terminación. Las cuotas por el uso anterior a la suspensión siguen siendo exigibles.

## 25. Vigencia y terminación

25.1. El Acuerdo empieza cuando lo aceptas. Continúa hasta que una de las partes lo termine.

25.2. Puedes terminar el Acuerdo en cualquier momento avisándonos a <legal@hometownworkforce.com> o cerrando tu cuenta. Los reembolsos siguen la Sección 14.

25.3. Podemos terminar el Acuerdo sin causa solo con al menos 90 días de aviso por escrito. En ese caso reembolsamos según la Sección 14.2.

25.4. Cualquier parte puede terminar el Acuerdo con causa:
  (a) si la otra parte lo incumple gravemente y no corrige el incumplimiento dentro de los 30 días siguientes al aviso;
  (b) de inmediato, si la otra parte cae en insolvencia.

25.5. También podemos terminar el Acuerdo de inmediato por un incumplimiento grave de la Sección 6 que cause daño. Podemos hacer lo mismo por un incumplimiento de la Sección 27, por fraude, o si la ley nos prohíbe continuar.

25.6. Podemos cerrar una cuenta sin saldo pagado y sin solicitudes durante 18 meses, con 90 días de aviso.

## 26. Efectos de la terminación

26.1. Cuando el Acuerdo termina, tu acceso termina y revocamos tus llaves.

26.2. Exporta los Registros que necesites antes de que termine el Acuerdo. Si pides una copia dentro de los 30 días siguientes a la terminación, atendemos tu solicitud. Borramos los Datos del Cliente dentro de los 30 días siguientes a la terminación. Los respaldos vencen dentro de los 7 días siguientes. Solo conservamos lo que la ley nos obliga a conservar.

26.3. Los montos que debas se vuelven exigibles. Los Créditos no usados terminan, salvo los reembolsos de la Sección 14.

26.4. Las Secciones 8.6, 9, 12, 14, 18, 19, 21 a 23, 26, 29 y 31 sobreviven a la terminación.

## 27. Controles de exportación y sanciones

27.1. Confirmas que no te encuentras en un país o región sujeto a un embargo integral de los Estados Unidos. También confirmas que no estás constituido conforme a las leyes de ese país o región, y que no resides habitualmente allí.

27.2. Confirmas que ni tú ni tus dueños figuran en una lista de sanciones o de partes restringidas. Se trata de las listas de los Estados Unidos, la Unión Europea, el Reino Unido o las Naciones Unidas.

27.3. No usarás el Servicio para un uso final prohibido, ni lo pondrás a disposición de una persona o país sancionado.

27.4. Puedes abrir una cuenta solo en los países y regiones que indica la Documentación.

27.5. Podemos suspender o terminar el Servicio de inmediato para cumplir esta Sección.

27.6. Cada parte cumplirá las leyes anticorrupción y contra el lavado de dinero que le apliquen.

## 28. Uso gratuito y de prueba

28.1. El modo de prueba y los Créditos gratuitos no tienen costo. Las Secciones 21.2 y 23.1 no les aplican.

## 29. Ley aplicable y jurisdicción

29.1. Las leyes del Estado de Misisipi, EE. UU., rigen el Acuerdo, sin considerar sus normas de conflicto de leyes. No aplica la Convención de las Naciones Unidas sobre los Contratos de Compraventa Internacional de Mercaderías.

29.2. Antes de demandar, las partes intentarán de buena fe durante 30 días resolver la disputa. Esto no aplica a medidas cautelares urgentes.

29.3. La jurisdicción exclusiva corresponde a los tribunales estatales ubicados en el Condado de Harrison, Misisipi. También corresponde al Tribunal de Distrito de los Estados Unidos para el Distrito Sur de Misisipi, División Sur. Cada parte se somete a su jurisdicción.

29.4. Cualquier parte puede pedir medidas cautelares ante cualquier tribunal competente para proteger su propiedad intelectual o su Información Confidencial.

29.5. En la medida en que la ley lo permita, cada parte renuncia al juicio con jurado.

29.6. Las disputas conforme a las Cláusulas Contractuales Tipo siguen la ley y los tribunales que esas cláusulas fijan. Nada en esta Sección elimina derechos a los que la ley no permite renunciar.

## 30. Avisos

30.1. Enviamos los avisos a los correos del dueño de la cuenta y del contacto de facturación, y en el portal. Un aviso se tiene por dado al enviarse, salvo que recibamos un aviso de falla de entrega.

30.2. Envíanos los avisos a <legal@hometownworkforce.com>. Para un aviso de incumplimiento o de terminación, envía además una copia por correo postal a 296 Beauvoir Rd, Biloxi, MS 39531, EE. UU. Un aviso dirigido a nosotros se tiene por dado el día hábil en que lo recibimos.

30.3. Mantén actualizados tus correos de contacto.

## 31. Disposiciones generales

31.1. Cesión. Ninguna parte puede ceder el Acuerdo sin el consentimiento de la otra. Cualquier parte puede cederlo sin consentimiento a una afiliada, o a un sucesor en una fusión o una venta del negocio, con aviso.

31.2. Fuerza mayor. Ninguna parte responde por retrasos causados por hechos fuera de su control razonable. Esto no excusa las obligaciones de pago.

31.3. Las partes son contratistas independientes.

31.4. No hay terceros beneficiarios, salvo los derechos que las Cláusulas Contractuales Tipo otorgan a los interesados.

31.5. Podemos usar subcontratistas. Respondemos por ellos. El DPA rige a los subencargados.

31.6. La versión en inglés prevalece. Ofrecemos la versión en español por conveniencia.

31.7. Si un tribunal declara inaplicable una disposición, el resto del Acuerdo sigue vigente. Una renuncia debe constar por escrito. Los títulos son solo de referencia.

31.8. Si los documentos se contradicen, aplica el siguiente orden de prioridad. Primero van las Cláusulas Contractuales Tipo y el Anexo del Reino Unido incorporados en el DPA. Después va el DPA, para Datos Personales. Luego, un formulario de pedido firmado por ambas partes. Después, estos Términos. Al final, la Documentación y la Lista de Precios.

31.9. El Acuerdo es el acuerdo completo sobre su objeto. Sustituye los acuerdos anteriores sobre ese objeto. Los términos de tus propias órdenes de compra nunca aplican. Un formulario de pedido firmado por ambas partes no es una orden de compra y conserva su lugar en la Sección 31.8.

31.10. La aceptación electrónica y los registros electrónicos son válidos y obligatorios.

## 32. Contacto

Hometown Workforce, LLC
296 Beauvoir Rd, Biloxi, MS 39531, EE. UU.
<legal@hometownworkforce.com>
