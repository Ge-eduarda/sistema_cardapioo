# Guia TWA — Google Play Store

## Requisitos Atendidos

- [x] manifest.json com `display: standalone`, `theme_color`, icons 192/512
- [x] Service Worker com cache offline
- [x] Meta tags mobile-first
- [x] assetlinks.json para verificação de domínio
- [x] .htaccess com headers corretos

## Passo 1: Gerar Screenshots

O Lighthouse e a Play Store exigem screenshots. Crie screenshots das telas principais:

```bash
# Use Chrome DevTools > Device Toolbar (Ctrl+Shift+M)
# Resolução: 1080x1920 (portrait)
# Salve em: recursos/imagens/screenshot-pedidos.png
# Salve em: recursos/imagens/screenshot-cardapio.png
```

## Passo 2: Configurar Digital Asset Links

### 2.1 Obter o SHA-256 do keystore

```bash
keytool -list -v -keystore seu-keystore.jks -alias seu-alias | grep SHA256
```

### 2.2 Atualizar assetlinks.json

Substitua `COLE_O_FINGERPRINT_DO_SEU_KEYSTORE_AQUI` pelo fingerprint SHA-256 obtido.

### 2.3 Hospedar o arquivo

O arquivo deve ser acessível em:
```
https://sparkcore.com.br/.well-known/assetlinks.json
```

Copie o arquivo `assetlinks.json` para a pasta `.well-known/` na raiz do domínio.

## Passo 3: Criar o App TWA no Google Play Console

### 3.1 No Android Studio

1. File > New > New Project > Empty Activity
2. Configure:
   - Package name: `br.com.sparkcore.orderup`
   - Language: Kotlin
   - Min SDK: 21

3. Adicione a dependência TWA no `build.gradle`:
```gradle
implementation 'com.google.androidbrowserhelper:androidbrowserhelper:2.5.0'
```

4. Configure o `AndroidManifest.xml`:
```xml
<activity
    android:name="com.google.androidbrowserhelper.trusted.LauncherActivity"
    android:exported="true">
    <intent-filter>
        <action android:name="android.intent.action.MAIN" />
        <category android:name="android.intent.category.LAUNCHER" />
    </intent-filter>
    <meta-data
        android:name="android.support.customtabs.trusted.DEFAULT_URL"
        android:value="https://sparkcore.com.br/OrderUp/publico/painel/pedidos.php" />
    <meta-data
        android:name="android.app.shortcuts"
        android:resource="@xml/shortcuts" />
</activity>
```

5. Crie `res/xml/shortcuts.xml`:
```xml
<?xml version="1.0" encoding="utf-8"?>
<shortcuts xmlns:android="http://schemas.android.com/apk/res/android">
    <shortcut
        android:shortcutId="pedidos"
        android:enabled="true"
        android:shortcutShortLabel="@string/shortcut_pedidos"
        android:shortcutLongLabel="@string/shortcut_pedidos">
        <intent
            android:action="android.intent.action.VIEW"
            android:data="https://sparkcore.com.br/OrderUp/publico/painel/pedidos.php" />
    </shortcut>
    <shortcut
        android:shortcutId="cardapio"
        android:enabled="true"
        android:shortcutShortLabel="@string/shortcut_cardapio"
        android:shortcutLongLabel="@string/shortcut_cardapio">
        <intent
            android:action="android.intent.action.VIEW"
            android:data="https://sparkcore.com.br/OrderUp/publico/painel/cardapio.php" />
    </shortcut>
</shortcuts>
```

### 3.2 Gerar o AAB (Android App Bundle)

1. Build > Generate Signed Bundle / APK
2. Selecione Android App Bundle
3. Crie um keystore (guarde a senha!)
4. Build release

### 3.3 Publicar na Play Store

1. Acesse [play.google.com/console](https://play.google.com/console)
2. Crie um novo app
3. Faça upload do AAB
4. Preencha as informações da loja
5. Envie para revisão

## Passo 4: Verificar no Lighthouse

No Chrome, abra as DevTools (F12) > Lighthouse > selecione "Progressive Web App":

Requisitos para pontuação máxima:
- [x] Service Worker registrado
- [x] Manifest com campos obrigatórios
- [x] Icons 192px e 512px
- [x] start_url responde 200 offline
- [x] theme_color e background_color
- [x] viewport meta tag
- [x] HTTPS (verificar em produção)
- [x] apple-touch-icon

## Checklist Final

### Servidor (sparkcore.com.br)
- [ ] HTTPS ativo
- [ ] `.well-known/assetlinks.json` acessível
- [ ] Headers do Service Worker funcionando
- [ ] Headers do manifest funcionando

### Play Console
- [ ] AAB gerado e enviado
- [ ] Screenshots 1080x1920
- [ ] Ícone 512x512
- [ ] Descrição preenchida
- [ ] Categoria: Food & Drink / Business

### Testes
- [ ] PWA instalável no Chrome desktop
- [ ] PWA instalável no Chrome Android
- [ ] Funciona offline
- [ ] Atalhos funcionam
- [ ] Splash screen aparece
