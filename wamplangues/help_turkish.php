<?php
//3.2.8 - New file
//3.3.0 - Modification of lines FcgidInitialEnv

$langues['fcgi_mode_link'] = 'FCGI modu yardımı';
$langues['fcgi_not_loaded'] = 'Apache modülü fcgid_module yüklenmediği için PHP, FCGI modunda kullanılamaz';
$langues['fcgi_mode_help'] = <<< 'FCGIEOT'
<h4>Wampserver ile PHP Hızlı CGI modunda nasıl kullanılır</h4>
CGI (Ortak Ağ Geçidi Arayüzü), bir web sunucusunun genellikle CGI programları veya CGI komut dosyaları olarak adlandırılan harici içerik üreten programlarla etkileşim kurmasının bir yolunu tanımlar. En aşina olduğunuz programlama dilini kullanarak web sitenize dinamik içerik koymanın basit bir yoludur.

<h5>- Apache modülü olarak yalnızca bir PHP sürümü</h5>
Başlangıçtan itibaren Wampserver, PHP yi bir Apache modülü olarak yükler:
  <code>LoadModule php_module "${INSTALL_DIR}/bin/php/php8.1.1/php8apache2_4.dll"</code>
Bu, tüm Sanal Sunucu, Takma Adlar ve Projelerin aynı PHP sürümünü kullanmasını sağlar.
Wampmanager'ın PHP menüsünden PHP sürümünü değiştirirseniz, bu yeni sürüm her yerde kullanılır.

<h5>- FCGI modunda birkaç PHP sürümü</h5>
Wampserver 3.2.8'den itibaren, PHP'yi CGI modunda kullanmak mümkündür, yani her Sanal Sunucu için önceden yüklenmiş eklentilere sahip farklı bir PHP sürümü tanımlayabilirsiniz. Bu, Sanal Sunucuların artık aynı PHP sürümünü kullanmak zorunda olmadığı anlamına gelir.

Apache fcgid_module (mod_fcgid.so), CGI uygulamasını basitleştirir.
Belgeler burada bulunur: <a href='https://httpd.apache.org/mod_fcgid/mod/mod_fcgid.html'>mod_fcgid</a>

<h5>- Önkoşullar</h5>
- 1 Apache modülleri klasöründe mod_fcgid.so dosyasının bulunması
- 2 httpd.conf dosyasında modül yükleme satırının bulunması
  <code>LoadModule fcgid_module modules/mod_fcgid.so</code> (Yorumlanmamış - Başında # işareti yok))
- 3 httpd.conf dosyasında fcgid_module modülünün ortak yapılandırma yönergelerinin bulunması
<code>
&lt;IfModule fcgid_module>
  FcgidMaxProcessesPerClass 300
  FcgidConnectTimeout 10
  FcgidProcessLifeTime 1800
  FcgidMaxRequestsPerProcess 0
  FcgidMinProcessesPerClass 0
  FcgidFixPathinfo 0
  FcgidZombieScanInterval 20
  FcgidMaxRequestLen 536870912
  FcgidBusyTimeout 120
  FcgidIOTimeout 120
  FcgidTimeScore 3
  FcgidPassHeader Authorization
  Define PHPROOT ${INSTALL_DIR}/bin/php/php
&lt;/IfModule>
</code>
Bu üç nokta 1, 2 ve 3, Wampserver 3.2.8 güncellemesi ile otomatik olarak yapılır.

<h5>- FCGI Sanal Sunucusu Oluşturma</h5>
- Wampserver 3.2.8 güncellemesinden sonra, 'http://localhost/add_vhost.php' sayfası, FCGI Sanal Sunucusu eklemeyi son derece kolaylaştırır.
Kullanılacak PHP sürümünün seçimi, Wampserver'ınızda kurulu olan PHP eklentilerinin sürümleriyle sınırlıdır ve bu da PHP sürümü hatasını önler.
Gerçekten de, bir Sanal Sunucuda Wampserver'da mevcut olmayan bir PHP sürümünü belirtmek, Apache hatasına ve bu sunucunun "çökmesine" neden olacaktır.

- Mevcut bir Sanal Sunucuyu, Wampserver PHP eklentilerinde zaten mevcut olan bir PHP sürümüyle FCGI modunu eklemek için değiştirmek istiyorsanız, sadece http://localhost/add_vhost.php sayfasına gidip Sanal Sunucu değiştirme formunu açmanız yeterlidir; böylece üç tıklamayla Sanal Sunucuya FCGI modunu ekleyebilir, PHP sürümünü değiştirebilir veya FCGI modunu kaldırabilirsiniz.
Bunun dikkate alınması için Wampserver'ı yenilemeniz gerekecektir.
Aynı sayfa http://localhost/add_vhost.php, Takma Ad ​​değiştirme formu aracılığıyla, FCGI modunu bir Takma Adına eklemeyi, PHP sürümünü değiştirmeyi veya FCGI modunu kaldırmayı üç tıklamayla yapmanıza da olanak tanır.

<h5>- Bazı ayrıntılar</h5>
Mevcut bir Sanal Sunucuya FCGI modu eklemek için, o Sanal Sunucunun &lt;/VirtualHost> sonunun hemen önüne aşağıdaki yönergeleri eklemeniz yeterlidir:
<code>
  &lt;IfModule fcgid_module>
    Define FCGIPHPVERSION "7.4.27"
    FcgidInitialEnv PHPRC "${PHPROOT}${FCGIPHPVERSION}/php.ini"
    &lt;Files ~ "\.php$">
      Options +Indexes +Includes +FollowSymLinks +MultiViews +ExecCGI
      AddHandler fcgid-script .php
      FcgidWrapper "${PHPROOT}${FCGIPHPVERSION}/php-cgi.exe" .php
    &lt;/Files>
  &lt;/IfModule>
</code>
PHP sürümü, Wampserver'ınızda bir PHP eklentisi olarak bulunmalı ve değiştirilebilir olmalıdır.
Tersine, bu satırları kaldırmak, Sanal Sunucunun Apache modülü olarak kullanılan PHP sürümüne geri dönmesine neden olur.

Takma Adlar için ise durum biraz daha karmaşıktır, önceki satırları iki parça halinde eklemeniz gerekir, ilk parça:
<code>
&lt;IfModule fcgid_module>
  Define FCGIPHPVERSION "7.4.27"
  FcgidCmdOptions ${PHPROOT}${FCGIPHPVERSION}/php-cgi.exe \
  InitialEnv PHPRC=${PHPROOT}${FCGIPHPVERSION}/php.ini
&lt;/IfModule>
</code>
&lt;Dizin... yönergesinden hemen önce.
İkinci kısım:
<code>
&lt;IfModule fcgid_module>
  &lt;Files ~ "\.php$">
    Options +Indexes +Includes +FollowSymLinks +MultiViews +ExecCGI
    AddHandler fcgid-script .php
    FcgidWrapper "${PHPROOT}${FCGIPHPVERSION}/php-cgi.exe" .php
  &lt;/Files>
&lt;/IfModule>
</code>
&lt;Dizin...>..&lt;/Dizin> bağlamı içinde, örneğin herhangi bir Takma Ad için aşağıdaki yapıyı elde etmek üzere:
<code>
Alias /myalias "g:/www/mydir/"
&lt;IfModule fcgid_module>
  Define FCGIPHPVERSION "7.4.27"
  FcgidCmdOptions ${PHPROOT}${FCGIPHPVERSION}/php-cgi.exe \
  InitialEnv PHPRC=${PHPROOT}${FCGIPHPVERSION}/php.ini
&lt;/IfModule>
&lt;Directory "g:/www/mydir/">
  Options Indexes FollowSymLinks
  AllowOverride all
  Yerel gerektirir
  &lt;IfModule fcgid_module>
    &lt;Files ~ "\.php$">
      Options +Indexes +Includes +FollowSymLinks +MultiViews +ExecCGI
      AddHandler fcgid-script .php
      FcgidWrapper "${PHPROOT}${FCGIPHPVERSION}/php-cgi.exe" .php
    &lt;/Files>
  &lt;/IfModule>
&lt;/Directory>
</code>

FCGIEOT;

?>