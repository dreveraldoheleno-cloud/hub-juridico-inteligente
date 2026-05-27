# 🚀 Guia de Deploy - Hub Jurídico Inteligente

## 📱 Deploy no GitHub

### 1. Criar Repositório no GitHub
1. Acesse [github.com](https://github.com)
2. Clique em **New repository**
3. Nome: `hub-juridico-inteligente`
4. Descrição: "Sistema inteligente de gestão de casos jurídicos com análise via IA"
5. Deixe como **Public** (ou Private se preferir)
6. **Não** inicialize com README (já temos)
7. Clique em **Create repository**

### 2. Configurar Git Remote
```bash
cd "C:\Users\dreve\Downloads\Hub Falando Direito\hub-juridico"

# Adicionar remote (substitua USERNAME pelo seu usuário GitHub)
git remote add origin https://github.com/USERNAME/hub-juridico-inteligente.git

# Renomear branch para main (GitHub usa main por padrão)
git branch -M main

# Push do código
git push -u origin main
```

### 3. Autenticar no GitHub CLI (Opcional mas recomendado)
```bash
gh auth login
# Selecione: GitHub.com
# Selecione: HTTPS
# Autentique no navegador
```

---

## 🌐 Deploy no Vercel (Frontend)

### 1. Criar Conta Vercel
1. Acesse [vercel.com](https://vercel.com)
2. Clique em **Sign Up**
3. Use sua conta GitHub para login mais fácil
4. Autorize Vercel para acessar seus repositórios

### 2. Importar Projeto
1. No dashboard Vercel, clique em **Add New...**
2. Selecione **Project**
3. Clique em **Import Git Repository**
4. Selecione `hub-juridico-inteligente`
5. Configure as opções:
   - **Framework Preset**: Vite
   - **Root Directory**: Deixe em branco (raiz do projeto)

### 3. Configurar Variáveis de Ambiente
Antes de fazer deploy, adicione as variáveis:

```
Environment Variables → Add new Variable

Nome: VITE_API_URL
Valor: https://seu-backend-vercel.vercel.app/api
(ou seu domínio de backend)

Nome: ANTHROPIC_API_KEY (opcional para frontend)
Valor: sua_chave_api
```

### 4. Configurar Build Settings
No Vercel:
- **Build Command**: `npm run build && cd client && npm run build`
- **Output Directory**: `client/dist`
- **Install Command**: `npm install && cd client && npm install`

### 5. Deploy
Clique em **Deploy** - Vercel fará o build e deployment automaticamente.

Sua aplicação estará disponível em: `https://seu-projeto.vercel.app`

---

## 🖥️ Deploy do Backend

### Opção 1: Railway (Recomendado)

#### 1. Criar Conta
- Acesse [railway.app](https://railway.app)
- Sign up com GitHub

#### 2. Criar Novo Projeto
1. Clique em **New Project**
2. Selecione **Deploy from GitHub repo**
3. Autorize Railway para acessar GitHub
4. Selecione `hub-juridico-inteligente`

#### 3. Adicionar Database PostgreSQL
1. Na página do projeto, clique em **+ Add Service**
2. Selecione **Database → PostgreSQL**
3. Railway criará a database automaticamente

#### 4. Configurar Variáveis de Ambiente
Railway detectará automaticamente:
- `DATABASE_URL` (da PostgreSQL)

Adicione manualmente:
```
PORT=5000
NODE_ENV=production
JWT_SECRET=seu-secret-super-seguro-aqui
ANTHROPIC_API_KEY=sk-ant-xxx
CORS_ORIGIN=https://seu-frontend.vercel.app
```

#### 5. Deploy
Railway fará o deploy automaticamente quando você fizer push no GitHub.

Seu backend estará em: `https://seu-projeto.up.railway.app`

---

### Opção 2: Render

#### 1. Criar Conta
- Acesse [render.com](https://render.com)
- Sign up com GitHub

#### 2. Criar Web Service
1. Dashboard → **New** → **Web Service**
2. Conectar GitHub
3. Selecionar `hub-juridico-inteligente`
4. Configurar:
   - **Name**: `hub-juridico-api`
   - **Runtime**: `Node`
   - **Build Command**: `npm install`
   - **Start Command**: `npm start`

#### 3. Adicionar PostgreSQL
1. Dashboard → **New** → **PostgreSQL**
2. Copiar connection string para `DATABASE_URL`

#### 4. Configurar Variáveis
Adicionar todas as variáveis listadas acima em **Environment**.

---

## 🔒 Segurança em Produção

### Checklist de Segurança
- [ ] Gerar JWT_SECRET seguro (use: `openssl rand -hex 32`)
- [ ] Nunca commitar `.env` (está em `.gitignore`)
- [ ] Usar HTTPS em todas as URLs
- [ ] Configurar CORS corretamente (apenas domínios permitidos)
- [ ] Validar entrada de usuário no backend
- [ ] Usar rate limiting para APIs
- [ ] Configurar HTTPS no banco de dados
- [ ] Implementar autenticação JWT no frontend
- [ ] Adicionar CAPTCHA se necessário
- [ ] Monitorar logs de erro (Sentry recomendado)

### Variáveis Sensíveis Necessárias
```env
# Obrigatório
DATABASE_URL=postgresql://user:password@host:5432/db_name
ANTHROPIC_API_KEY=sk-ant-seu-api-key
JWT_SECRET=seu-secret-aleatorio

# Recomendado
CORS_ORIGIN=https://seu-dominio.com
NODE_ENV=production
LOG_LEVEL=warn
```

---

## 📊 URLs de Produção (Exemplo)

Após deploy:
- **Frontend**: `https://hub-juridico.vercel.app`
- **Backend**: `https://hub-juridico-api.railway.app`
- **Database**: Gerenciada por Railway/Render

---

## 🔄 Pipeline CI/CD

### GitHub Actions (Automático)
Crie `.github/workflows/deploy.yml`:

```yaml
name: Deploy

on:
  push:
    branches: [main]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - uses: actions/setup-node@v3
        with:
          node-version: 18
      - run: npm install
      - run: npm run build
      - run: npm run test
```

---

## 🐛 Troubleshooting Deploy

### Vercel
- **Build fails**: Verifique `npm run build` localmente
- **API não conecta**: Confirme `VITE_API_URL` no Vercel
- **CORS error**: Configure `CORS_ORIGIN` no backend

### Railway/Render
- **Database connection fails**: Verifique `DATABASE_URL`
- **Port error**: Certifique-se que a porta é `5000`
- **Environment variables**: Recarregue o app após adicionar

---

## 📈 Próximas Etapas

1. **Domínio Custom**: Aponte `seu-dominio.com` → Vercel
2. **HTTPS**: Automático com Vercel e Railway
3. **Monitoramento**: Integrar Sentry ou LogRocket
4. **Backups**: Configurar backup automático do PostgreSQL
5. **Scaling**: Aumentar recursos conforme necessário

---

## 💬 Suporte

- [Documentação Vercel](https://vercel.com/docs)
- [Documentação Railway](https://railway.app/docs)
- [Documentação Render](https://render.com/docs)
- Problemas? Abra uma issue no GitHub
