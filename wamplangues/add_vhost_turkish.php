<?php
//3.1.1 - NotwwwDir
//3.1.3 - VirtualHostPortNone
//3.1.4 - txtTLDdev
//3.1.9 - VirtualHostName modified - Accept diacritical characters (IDN)
//3.2.6 - HoweverWamp
//3.2.8 - phpNotExists - VirtualHostPhpFCGI - modifyForm - modifyVhost - modAliasForm
//      - modifyAlias - StartAlias - ModifiedAlias - NoModifyAlias - HoweverAlias
//  modified: VirtualHostPort (%s replaced by below ) - Start - VirtualCreated - However - HoweverWamp
//  array $langues_help added.
//3.3.0 - Modification of lines FcgidInitialEnv
//3.3.2 - Suppress $langues[''VirtualSubMenuOn']

$langues = array(
	'langue' => 'Turkish',
	'locale' => 'turkish',
	'addVirtual' => 'Sanal Sunucu Ekle',
	'backHome' => 'Ana sayfaya geri dön',
	'UncommentInclude' => '%s dosyasında <code>#Include conf/extra/httpd-vhosts.conf</code><br>satırındaki <small>(Suppress #)</small> yorumunu kaldır',
	'FileNotExists' => '<code>%s</code> dosyası mevcut değil',
	'txtTLDdev' => 'Sunucu Adı %s, web tarayıcıları tarafından tekelinde tutulan TLD %s kullanıyor. Başka bir TLD kullanın (örneğin .test)',
	'FileNotWritable' => '<code>%s</code> dosyası yazılabilir değil',
	'DirNotExists' => '<code>%s</code> dosyası mevcut değil veya bir dizin değil',
	'NotwwwDir' => '<code>%s</code> klasörü "yerel sunucu" için ayrılmıştır. Lütfen başka bir klasör kullanın.',
	'NotCleaned' => '<code>%s</code> dosyası temizlenmedi. <br>Aşağıdaki gibi Sanal Sunucu örnekleri kalmıştır: dummy-host.example.com',
	'NoVirtualHost' => '<code>%s</code> dosyasında tanımlanmış bir Sanal Sunucu yok.><br>En azından yerel sunucu için bir Sanal Sunucu olmalı.',
	'NoFirst' => 'İlk Sanal Sunucu, <code>%s</code> dosyasında <code>localhost</code> olmalıdır',
	'ServerNameInvalid' => 'Sunucu Adı <code>%s</code> geçersiz.',
	'LocalIpInvalid' => 'Yerel IP <code>%s</code> geçersiz.',
	'VirtualHostName' => '<code>Sanal Sunucunun</code> adı. Boşluk yok - Alt çizgi (_) yok. ',
	'VirtualHostFolder' => 'Sanal Sunucu klasörünün tam mutlak yolu <code>path</code> <i>Örnekler: C:/wamp/www/projet/ veya E:/www/site1/</i> ',
	'VirtualHostIP' => 'Eğer Sanal Sunucuyu IP adresiyle kullanmak istiyorsanız: <code class="option">yerel IP</code> 127.x.y.z ',
	'VirtualHostPhpFCGI' => 'PHP dosyasını FCGI modunda kullanmak istiyorsanız: <code class="option">Kabul edilen sürümler</code> aşağıda ',
	'VirtualHostPort' => 'Eğer</code> varsayılan <code class="option">Kabul edilen bağlantı noktaları</code> dışında bir "Dinleme bağlantı noktası" kullanmak istiyorsanız ',
	'VirtualHostPortNone' => 'Varsayılanın dışında bir "Dinleme bağlantı noktası" kullanmak istiyorsanız, Sağ Tıklama Araçları aracılığıyla Apache üzerine bir Dinleme Bağlantı Noktası eklemelisiniz ',
	'VirtualAlreadyExist' => 'Sunucu Adı <code>%s</code> zaten mevcut',
	'VirtualIpAlreadyUsed' => 'Yerel IP <code>%s</code> zaten mevcut',
	'VirtualPortNotExist' => '<code>%s</code> bağlantı noktası bir Apache "Dinleme bağlantı noktası" değil',
	'VirtualPortExist' => '<code>%s</code> bağlantı noktası varsayılan Apache "Dinleme bağlantı noktası"dır ve belirtilmemelidir',
	'VirtualHostExists' => 'Sanal Sunucu zaten tanımlanmış:',
	'Start' => 'Sanal Sunucunun oluşturulmasını/değiştirilmesini başlat (Biraz zaman alabilir...)',
	'StartAlias' => 'Takma adın değiştirilmesini başlat',
	'GreenErrors' => 'Yeşil çerçeveli hatalar otomatik olarak düzeltilebilir.',
	'Correct' => 'Yeşil kenarlık paneli içindeki hataların otomatik düzeltmesini başlat',
	'NoModify' => '<code>httpd-vhosts.conf</code> veya <code>hosts</code> dosyalarını değiştirmek mümkün değil',
	'NoModifyAlias' => 'Takma ad değiştirilmedi',
	'VirtualCreated' => 'Dosyalar değiştirildi. Sanal sunucu <code>%s</code> oluşturuldu/değiştirildi',
	'ModifiedAlias' => '<code>%s</code> takma adı değiştirildi',
	'CommandMessage' => 'DNS güncellemesi için konsoldan gelen mesajlar:',
	'However' => '"Sanal Sunucu Ekle" seçeneğini doğrulayarak başka bir Sanal Sunucu ekleyebilir/değiştirebilirsiniz.<br>Ancak, bu yeni Sanal Sunucuların Wampmanager (Apache) tarafından dikkate alınması için, Wampmanager simgesinin Sağ Tıklama Araçlar menüsünden<br><code>DNS yi Yeniden Başlat</code><br> öğesini çalıştırmanız gerekir.,
	'HoweverAlias' => '"Sanal Sunucu Ekle seçeneğini doğrulayarak başka bir Takma Adı değiştirebilirsiniz.<br>Ancak, değiştirilen bu Takma Adların Wampmanager (Apache) tarafından dikkate alınması için, Wampmanager simgesinin sağ tıklama menüsünden<br><code>DNS yi yeniden başlat</code><br> seçeneğini çalıştırmanız gerekir.,
	'HoweverWamp' => 'Oluşturulan/değiştirilen Sanal Sunucu, Apache tarafından dikkate alındı.<br>Sanal Sunucu Ekle seçeneğini doğrulayarak başka bir Sanal Sunucu ekleyebilir/değiştirebilirsiniz.<br>Bu yeni Sanal Sunucu üzerinde çalışmaya başlayabilirsiniz.<br>Ancak bu yeni Sanal Sunucuların Wampmanager menüleri tarafından dikkate alınabilmesi için, Wampmanager simgesinin sağ tıklama menüsünden<br><code>Yenile</code><br> öğesini başlatmanız gerekir.</i>',
	'suppForm' => 'Sanal Sunucu formunu sil',
	'suppVhost' => 'Sanal Sunucuyu sil',
	'modifyForm' => 'Sanal Sunucu formunu değiştir',
	'modifyVhost' => 'Sanal Sunucuyu değiştir',
	'modAliasForm' => 'Takma Ad formunu değiştir',
	'modifyAlias' => 'Takma Adı değiştir',
	'Required' => 'Gerekli',
	'Optional' => 'İsteğe bağlı',
	'phpNotExists' => 'PHP sürümü mevcut değil',
	);


?>