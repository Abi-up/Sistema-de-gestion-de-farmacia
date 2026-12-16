<?php

return [
    'version' => env('PRIVACIDAD_VERSION', 'borrador-1'),
    'validado' => (bool) env('PRIVACIDAD_VALIDADO', false),
    'advertencia' => 'Borrador para revisión del responsable de la farmacia. No es un aviso legalmente validado. En pruebas, la aceptación registra la lectura de este borrador y no sustituye el consentimiento específico que pudiera corresponder a datos de salud.',
    'legales' => [
        'responsable' => ['etiqueta' => 'Nombre o razón social del responsable legal', 'valor' => env('PRIVACIDAD_RESPONSABLE')],
        'domicilio' => ['etiqueta' => 'Domicilio legal para este aviso', 'valor' => env('PRIVACIDAD_DOMICILIO')],
        'contacto_derechos' => ['etiqueta' => 'Medio de contacto para solicitudes sobre datos personales', 'valor' => env('PRIVACIDAD_CONTACTO_DERECHOS')],
        'procedimiento_derechos' => ['etiqueta' => 'Procedimiento para acceso, rectificación, cancelación, oposición, revocación y limitación de uso', 'valor' => env('PRIVACIDAD_PROCEDIMIENTO_DERECHOS')],
        'conservacion' => ['etiqueta' => 'Plazos y criterios de conservación y eliminación', 'valor' => env('PRIVACIDAD_CONSERVACION')],
        'transferencias' => ['etiqueta' => 'Destinatarios, encargados, transferencias y condiciones aplicables', 'valor' => env('PRIVACIDAD_TRANSFERENCIAS')],
        'datos_salud' => ['etiqueta' => 'Tratamiento y consentimiento específico para datos de salud; atención de menores cuando corresponda', 'valor' => env('PRIVACIDAD_DATOS_SALUD')],
        'cambios' => ['etiqueta' => 'Medio para comunicar cambios del aviso y fecha de entrada en vigor', 'valor' => env('PRIVACIDAD_CAMBIOS')],
    ],
    'secciones' => [
        'Datos utilizados por la aplicación' => [
            'Cuentas de clientes y trabajadores: nombre, apellidos, usuario, correo electrónico y teléfono opcional. Las contraseñas se guardan mediante hash; el sistema administra el estado de la cuenta y, para trabajadores, roles y permisos.',
            'Operaciones: productos y cantidades de apartados, ventas, entregas, devoluciones y movimientos registrados. La bitácora identifica al usuario que realiza cada operación y su fecha.',
            'Seguridad y acceso: se utilizan cookies de sesión. Los intentos fallidos de inicio de sesión pueden registrar una dirección IP en la bitácora de seguridad; el registro de aceptación del aviso no vuelve a recopilar esa información.',
            'Recetas presentadas en mostrador: paciente, médico, cédula profesional, fecha de emisión, medicamentos, indicaciones y cantidades prescritas y surtidas. Estos registros pueden contener información de salud y no se publican en el catálogo.',
        ],
        'Uso funcional de los datos' => [
            'Los datos de cuenta permiten identificar al usuario, iniciar sesión, recuperar el acceso mediante su correo y administrar sus propios apartados.',
            'Los registros operativos permiten reservar existencias, preparar productos, registrar ventas y devoluciones y mantener trazabilidad. Los permisos limitan las operaciones disponibles para cada trabajador.',
            'Los datos de recetas se utilizan para verificar la vigencia y las cantidades pendientes al dispensar medicamentos que requieren receta. El portal no ofrece pagos en línea ni carga de archivos de recetas por clientes.',
            'Estas descripciones corresponden al funcionamiento del software. El responsable debe confirmar las finalidades definitivas, distinguir las que correspondan y completar su fundamento y los mecanismos de consentimiento antes de publicar.',
        ],
        'Acceso y servicios externos' => [
            'El catálogo público muestra datos de productos y disponibilidad general. Las cuentas, recetas, ventas y movimientos internos requieren autenticación y permisos; cada cliente consulta sus propios apartados.',
            'La aplicación utiliza sesiones para mantener el acceso. Las páginas públicas cargan tipografías de Google Fonts y el mapa de Contacto desde OpenStreetMap. Al cargar esos recursos el navegador se conecta a servicios externos. El responsable debe revisar sus condiciones, proveedores y tratamiento de datos antes de definir el aviso final.',
            'No se afirma que existan transferencias autorizadas, plazos de conservación o finalidades publicitarias aprobadas. Esos datos deben ser definidos por el responsable de la farmacia.',
        ],
        'Aceptación y alcance' => [
            'La aplicación registra únicamente el usuario, la fecha y hora de aceptación, la versión presentada y una huella del contenido. No agrega dirección IP ni datos del dispositivo a este registro.',
            'El administrador da de alta a los trabajadores y confirma la entrega del aviso; no acepta en su nombre. Cada trabajador completa la aceptación personal en su primer acceso. No se atribuyen aceptaciones a cuentas existentes de forma retroactiva.',
            'La lectura o aceptación de este aviso no reemplaza los mecanismos específicos de consentimiento ni los documentos que el responsable determine necesarios para datos de salud.',
        ],
    ],
    'resumen' => [
        'Se utilizan datos de identificación y contacto para gestionar cuentas, acceso y apartados. Los trabajadores registran las operaciones de la farmacia conforme a sus permisos.',
        'Las recetas presentadas en mostrador incluyen datos de paciente y prescripción para validar la dispensación. Esta información puede ser sensible y no se muestra públicamente.',
        'La bitácora mantiene trazabilidad de las operaciones. Los clientes consultan sus propios apartados; las funciones internas están protegidas por autenticación y permisos.',
        'El responsable legal, el domicilio del aviso, el contacto y procedimientos sobre derechos, los plazos de conservación y las condiciones de terceros deben completarse y revisarse antes de la publicación definitiva.',
    ],
];
