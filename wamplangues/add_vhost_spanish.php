<?php
//3.1.1 - NotwwwDir
//3.1.3 - VirtualHostPortNone
//3.1.4 - txtTLDdev
//3.1.9 - VirtualHostName modified - Accept diacritical characters (IDN)
//3.2.6 - HoweverWamp
//3.2.8 - phpNotExists - VirtualHostPhpFCGI - modifyForm - modifyVhost - modAliasForm
//      - modifyAlias - StartAlias - ModifiedAlias - NoModifyAlias - HoweverAlias
//  modified: VirtualHostPort (%s replaced by below ) - Start - VirtualCreated - However - HoweverWamp
//  array $langues_help added. (Discarded - Not used in code)
//3.3.0 - Modification of lines FcgidInitialEnv
//3.3.2 - Suppress $langues[''VirtualSubMenuOn']

$langues = array(
	'langue' => 'Español',
	'locale' => 'spanish',
	'addVirtual' => 'Añadir un alojamiento virtual',
	'backHome' => 'Volver a la página de inicio',
	'UncommentInclude' => 'Descomente <small>(Suprima #)</small> la línea <code>#Include conf/extra/httpd-vhosts.conf</code><br>en el archivo %s',
	'FileNotExists' => 'El archivo <code>%s</code> no existe',
	'txtTLDdev' => 'El nombre de servidor (ServerName) %s usa el TLD %s que está reservado por los navegadores web. Use otro TLD (por ejemplo .test)',
	'FileNotWritable' => 'El archivo <code>%s</code> no se puede escribir',
	'DirNotExists' => '<code>%s</code> no existe o no es un directorio',
	'NotwwwDir' => 'La carpeta <code>%s</code> está reservada para "localhost". Por favor, use otra carpeta.',
	'NotCleaned' => 'El archivo <code>%s</code> no se ha limpiado.<br>Aún quedan ejemplos de alojamientos virtuales como: dummy-host.example.com',
	'NoVirtualHost' => 'No hay ningún alojamiento virtual definido en <code>%s</code><br>Debería tener al menos el alojamiento virtual para localhost.',
	'NoFirst' => 'El primer alojamiento virtual debe ser <code>localhost</code> en el archivo <code>%s</code>',
	'ServerNameInvalid' => 'El ServerName <code>%s</code> no es válido.',
	'LocalIpInvalid' => 'La IP local <code>%s</code> no es válida.',
	'VirtualHostName' => 'Nombre del <code>alojamiento virtual</code> Sin espacios - Sin guiones bajos(_) ',
	'VirtualHostFolder' => '<code>Ruta</code> absoluta completa de la <code>carpeta</code> del alojamiento virtual <i>Ejemplos: C:/wamp/www/proyecto/ o E:/www/sitio1/</i> ',
	'VirtualHostIP' => '<code class="option">Si</code> desea utilizar el alojamiento virtual por IP: <code class="option">IP local</code> 127.x.y.z ',
	'VirtualHostPhpFCGI' => '<code class="option">Si</code> desea utilizar PHP en modo FCGI <code class="option">Versiones aceptadas</code> a continuación ',
	'VirtualHostPort' => '<code class="option">Si</code> desea utilizar un "Puerto de escucha" distinto al predeterminado <code class="option">Puertos aceptados</code> a continuación ',
	'VirtualHostPortNone' => 'Si desea utilizar un "Puerto de escucha" distinto al predeterminado, debe añadir un Puerto de escucha a Apache mediante Clic derecho -> Herramientas ',
	'VirtualAlreadyExist' => 'El ServerName <code>%s</code> ya existe',
	'VirtualIpAlreadyUsed' => 'La IP local <code>%s</code> ya existe',
	'VirtualPortNotExist' => 'El puerto <code>%s</code> no es un "Puerto de escucha" de Apache',
	'VirtualPortExist' => 'El puerto <code>%s</code> es el "Puerto de escucha" predeterminado de Apache y no debe mencionarse',
	'VirtualHostExists' => 'Servidor virtual ya definido:',
	'Start' => 'Iniciar la creación o modificación del alojamiento virtual (Puede tardar un poco...)',
	'StartAlias' => 'Iniciar la modificación del Alias',
	'GreenErrors' => 'Los errores enmarcados en verde pueden corregirse automáticamente.',
	'Correct' => 'Iniciar la corrección automática de errores dentro del panel de bordes verdes',
	'NoModify' => 'Imposible modificar los archivos <code>httpd-vhosts.conf</code> o <code>hosts</code>',
	'NoModifyAlias' => 'El Alias no ha sido modificado',
	'VirtualCreated' => 'Los archivos han sido modificados. El alojamiento virtual <code>%s</code> fue creado/modificado',
	'ModifiedAlias' => 'El Alias <code>%s</code> ha sido modificado',
	'CommandMessage' => 'Mensajes de la consola para actualizar el DNS:',
	'However' => 'Puede añadir/modificar otro alojamiento virtual validando "Añadir un alojamiento virtual".<br>Sin embargo, para que estos nuevos alojamientos virtuales sean tenidos en cuenta por Wampmanager (Apache), debe ejecutar el elemento<br><code>Reiniciar DNS</code><br>del menú Clic derecho -> Herramientas del icono de Wampmanager.</i>',
	'HoweverAlias' => 'Puede modificar otro Alias validando "Añadir un alojamiento virtual".<br>Sin embargo, para que estos Alias modificados sean tenidos en cuenta por Wampmanager (Apache), debe ejecutar el elemento<br><code>Reiniciar DNS</code><br>del menú Clic derecho -> Herramientas del icono de Wampmanager.</i>',
	'HoweverWamp' => 'El alojamiento virtual creado o modificado ha sido tenido en cuenta por Apache.<br>Puede añadir o modificar otro alojamiento virtual validando "Añadir un alojamiento virtual".<br>Puede empezar a trabajar en este nuevo alojamiento virtual.<br>Pero para que estos nuevos alojamientos virtuales sean tenidos en cuenta por los menús de Wampmanager, debe ejecutar el elemento<br><code>Refrescar</code><br>del menú del icono de Wampmanager (Clic derecho).</i>',
	'suppForm' => 'Formulario para eliminar alojamiento virtual',
	'suppVhost' => 'Eliminar alojamiento virtual',
	'modifyForm' => 'Formulario para modificar alojamiento virtual',
	'modifyVhost' => 'Modificar alojamiento virtual',
	'modAliasForm' => 'Formulario para modificar Alias',
	'modifyAlias' => 'Modificar Alias',
	'Required' => 'Obligatorio',
	'Optional' => 'Opcional',
	'phpNotExists' => 'La versión de PHP no existe',
	);
?>