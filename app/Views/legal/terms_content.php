<?php
$termsVersion = $termsVersion ?? \App\Controllers\AuthController::TERMS_VERSION;
?>
<div class="hm-legal-doc">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div class="small text-muted">
            <i class="bi bi-file-earmark-text me-1 text-primary"></i>
            Términos de Uso y Política de Derechos de Autor
        </div>
        <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-semibold">
            Versión <?= htmlspecialchars((string) $termsVersion, ENT_QUOTES, 'UTF-8') ?>
        </span>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">1. Naturaleza de la plataforma (herramienta vacía y sin fines de lucro)</h6>
        <p class="mb-0">
            <strong>Himnario</strong> es una herramienta técnica de uso ministerial, educativo y congregacional, <strong>gratuita y sin fines de lucro</strong>, diseñada para organizar, leer y proyectar repertorios y lecturas bíblicas. La plataforma se entrega como un <strong>sistema vacío</strong>: no provee, selecciona, distribuye ni comercializa letras de canciones, partituras, grabaciones de audio ni videos protegidos por derechos de autor. Todo el repertorio existente en cada espacio es ingresado directamente por sus propios usuarios o iglesias.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">2. Modalidades de cuenta y representación de iglesias</h6>
        <ul class="mb-2 ps-3">
            <li class="mb-1"><strong>Cuenta de Iglesia o Ministerio:</strong> crea un espacio privado e independiente para la congregación, administrado por el usuario que realiza el registro, quien podrá gestionar repertorios y accesos de su equipo.</li>
            <li><strong>Cuenta Individual (Espacio Personal):</strong> crea un espacio privado de uso personal, independiente de cualquier iglesia, destinado a la organización y estudio del propio usuario.</li>
        </ul>
        <p class="mb-0">
            Si te registras o utilizas la plataforma en representación de una iglesia, ministerio u organización, declaras contar con la autoridad necesaria para aceptar estos Términos en su nombre y asumes el compromiso de velar por que todos los usuarios autorizados de tu espacio cumplan con estas condiciones.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">3. Tu contenido, licencia técnica y responsabilidad exclusiva</h6>
        <p class="mb-2">
            Cada iglesia o usuario individual conserva el <strong>100&nbsp;% de los derechos</strong> sobre los textos, letras, configuraciones y archivos que cargue en su espacio ("Tu Contenido"). Al utilizar la plataforma, otorgas al administrador y a sus proveedores técnicos de alojamiento únicamente el permiso limitado y necesario para almacenar, respaldar, procesar y mostrar Tu Contenido con el fin de prestar el servicio.
        </p>
        <p class="mb-2">
            Cada iglesia o usuario es el <strong>único y exclusivo responsable</strong> de las letras, traducciones, textos, imágenes, enlaces y demás material que suba, almacene, edite o proyecte, así como de cualquier dato de terceros (por ejemplo, nombres de integrantes o correos) que ingrese en la plataforma.
        </p>
        <p class="mb-0">
            Al registrarse y utilizar la plataforma, el usuario declara y garantiza que cuenta con todas las autorizaciones, permisos o licencias vigentes exigidas por la normativa aplicable —por ejemplo, licencias congregacionales como <strong>CCLI</strong>, permisos directos de autores, compositores o editoriales, o que se trata de obras de <strong>dominio público</strong> o de autoría propia— tanto para almacenar como para proyectar o compartir dicho material dentro de su congregación.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">4. Copia o traspaso de canciones entre espacios</h6>
        <p class="mb-0">
            La copia de canciones entre <strong>dos iglesias distintas</strong> está restringida exclusivamente a obras marcadas como <strong>Dominio público</strong>, con el fin de respetar la no transferibilidad de licencias congregacionales como CCLI. Las copias hacia o desde tu <strong>Espacio Personal</strong> son una utilidad técnica de edición y <strong>no transfieren ninguna licencia ni autorización de derechos de autor</strong>; el espacio de destino siempre debe contar con sus propios permisos vigentes antes de proyectar obras protegidas.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">5. Archivos multimedia locales y textos bíblicos</h6>
        <p class="mb-2">
            Esta plataforma no exige ni promueve alojar archivos de audio o video protegidos en el servidor. Cuando se selecciona un archivo de audio o video desde el equipo del usuario, su reproducción ocurre localmente en el navegador sin subir dicho archivo al hosting. Asimismo, queda prohibido cargar software malicioso, scripts dañinos o intentar vulnerar la seguridad del servicio.
        </p>
        <p class="mb-0">
            Los derechos sobre las traducciones bíblicas pertenecen íntegramente a sus respectivas sociedades bíblicas o editoriales. Cada usuario e iglesia se compromete a respetar los términos de uso y licencias de las versiones bíblicas utilizadas.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">6. Ausencia de monitoreo previo y propiedad intelectual de terceros</h6>
        <p class="mb-0">
            Todos los derechos de autor sobre letras, composiciones musicales, arreglos, grabaciones, traducciones y marcas pertenecen exclusivamente a sus respectivos autores, compositores, intérpretes y editoriales. Himnario no reclama titularidad sobre los contenidos cargados por sus usuarios ni asume obligación de revisar o monitorear previamente el material ingresado, por lo que no garantiza la exactitud, integridad ni legalidad de los contenidos almacenados por terceros.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">7. Procedimiento de notificación y retiro de contenido (Ley N.º 17.336)</h6>
        <p class="mb-2">
            En conformidad con la <strong>Ley N.º 17.336 sobre Propiedad Intelectual de Chile</strong> (incluyendo sus normas sobre prestadores de servicios de almacenamiento de datos a petición de usuarios), si eres titular de derechos de autor o representante legal y consideras que algún material alojado en esta plataforma vulnera tus derechos, puedes enviar una notificación al canal oficial de contacto:
        </p>
        <div class="alert alert-light border py-2 px-3 mb-2 small">
            <i class="bi bi-envelope-at me-1 text-primary"></i>
            <strong>Canal de notificaciones:</strong>
            <a href="mailto:marcos.bustos.castillo@gmail.com" class="text-decoration-none fw-semibold">marcos.bustos.castillo@gmail.com</a>
        </div>
        <p class="mb-0">
            Indica en tu mensaje la obra protegida, la identificación del contenido reportado y los antecedentes que acrediten tu titularidad o representación. El administrador revisará el aviso y procederá al retiro o bloqueo expedito del material cuando corresponda, así como al cumplimiento inmediato de cualquier resolución judicial competente.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">8. Seguridad de la cuenta y responsabilidad sobre respaldos</h6>
        <p class="mb-0">
            Cada usuario es responsable de resguardar la confidencialidad de su contraseña y de toda actividad realizada desde su cuenta, debiendo avisar al administrador ante cualquier uso no autorizado. Asimismo, cada iglesia y usuario es responsable de mantener copias de respaldo periódicas de su repertorio; la plataforma no responde por pérdida, alteración o corrupción accidental de datos.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">9. Servicio «tal cual», limitación de responsabilidad y modificaciones</h6>
        <p class="mb-2">
            La plataforma se ofrece <strong>«tal cual» y según disponibilidad</strong>, sin garantías expresas ni implícitas de disponibilidad ininterrumpida, idoneidad para un fin particular ni ausencia de errores. En la máxima medida permitida por la ley, el administrador no será responsable por daños indirectos, incidentales o consecuenciales derivados del uso o imposibilidad de uso del servicio.
        </p>
        <p class="mb-0">
            El administrador podrá modificar, suspender o discontinuar funcionalidades, así como actualizar estos Términos cuando sea necesario, procurando informar cambios relevantes en la propia plataforma. El uso continuado del servicio tras la publicación de una nueva versión implica su aceptación.
        </p>
    </div>

    <div class="hm-legal-section">
        <h6 class="hm-legal-heading">10. Suspensión y cancelación de cuentas</h6>
        <p class="mb-0">
            Puedes dejar de utilizar la plataforma en cualquier momento. El administrador se reserva el derecho de suspender temporalmente o cancelar de forma definitiva el acceso de usuarios o iglesias que incurran en infracciones reiteradas a los derechos de propiedad intelectual, incumplan estos Términos, utilicen la plataforma con fines comerciales no autorizados o pongan en riesgo la seguridad o continuidad del servicio.
        </p>
    </div>

    <div class="hm-legal-section mb-0">
        <h6 class="hm-legal-heading">11. Registro de aceptación y datos de cuenta</h6>
        <p class="mb-0">
            Para operar el servicio y dejar constancia de tu conformidad con estas condiciones, al crear una cuenta se registran únicamente los datos básicos de acceso (nombre, usuario, contraseña cifrada y, si corresponde, nombre de la iglesia) junto con la versión aceptada de estos términos, la fecha y hora de aceptación y la dirección IP desde la cual se realizó el registro.
        </p>
    </div>
</div>
