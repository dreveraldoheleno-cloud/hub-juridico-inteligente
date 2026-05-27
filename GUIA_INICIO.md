# 🚀 Guia de Início Rápido - Hub Jurídico Inteligente

## 📋 Pré-requisitos

- Node.js 18+ e npm
- PostgreSQL 14+ ou Docker Desktop
- Uma chave de API do Anthropic Claude (opcional para IA)

## ⚡ Início Rápido com Docker (Recomendado)

### 1. Clonar e Configurar
```bash
cd hub-juridico
cp .env.example .env
# Edite .env e adicione sua ANTHROPIC_API_KEY
```

### 2. Iniciar com Docker Compose
```bash
docker-compose up
```

Acesse:
- **Frontend**: http://localhost:5173
- **API**: http://localhost:5000
- **Banco de dados**: localhost:5432

## 🖥️ Início Rápido Local (Sem Docker)

### 1. Setup Backend

```bash
# Instalar dependências
npm install

# Configurar variáveis de ambiente
cp .env.example .env
# Edite .env com suas configurações

# Iniciar PostgreSQL local
# Certifique-se de que PostgreSQL está rodando na porta 5432

# Executar migrations (opcional)
psql -U postgres -d hub_juridico -f src/database/schema.sql

# Iniciar servidor
npm run dev:server
```

### 2. Setup Frontend

```bash
cd client

# Instalar dependências
npm install

# Iniciar dev server
npm run dev
```

Acesse http://localhost:5173

## 📊 Estrutura do Projeto

```
hub-juridico/
├── src/                      # Backend TypeScript
│   ├── api/                 # Rotas REST
│   ├── services/            # Lógica de negócio
│   ├── database/            # Schema SQL
│   └── utils/               # Helpers
├── client/                  # Frontend React
│   ├── src/
│   │   ├── pages/          # Páginas principais
│   │   ├── components/     # Componentes reutilizáveis
│   │   └── services/       # Integração API
│   └── index.html
├── docker-compose.yml       # Stack local
└── README.md               # Documentação principal
```

## 🎯 Funcionalidades Principais

### 1. Dashboard
- Visão geral de todos os casos
- Estatísticas em tempo real
- Alertas de prazos críticos
- Performance mensal

### 2. Gestão de Casos
- CRUD completo
- Rastreamento de status
- Timeline processual
- Anexação de documentos

### 3. Análise IA
- **Análise de Caso**: Resumo e avaliação de risco
- **Resumo de Documento**: Síntese automática
- **Estratégia**: Sugestões jurídicas
- **Jurisprudência**: Encontrar decisões relevantes

### 4. Gestão de Prazos
- Alertas automáticos
- Cálculo inteligente
- Priorização

## 🔑 Variáveis de Ambiente

```env
# Server
PORT=5000
NODE_ENV=development

# Database
DB_HOST=localhost
DB_PORT=5432
DB_NAME=hub_juridico
DB_USER=postgres
DB_PASSWORD=postgres

# Auth
JWT_SECRET=seu_secret_aqui

# IA
ANTHROPIC_API_KEY=sk-ant-seu-api-key

# Frontend
VITE_API_URL=http://localhost:5000/api
```

## 🧪 Testes

```bash
# Backend
npm run test

# Frontend
cd client && npm run test
```

## 📚 API Endpoints

### Cases
- `GET /api/cases` - Listar casos
- `POST /api/cases` - Criar caso
- `GET /api/cases/:id` - Detalhe
- `PUT /api/cases/:id` - Atualizar
- `GET /api/cases/:id/timeline` - Timeline
- `GET /api/cases/:id/deadlines` - Prazos

### Analysis (IA)
- `POST /api/analysis/case` - Analisar caso
- `POST /api/analysis/document` - Gerar documento
- `POST /api/analysis/summarize` - Resumir
- `POST /api/analysis/strategy` - Sugestões
- `POST /api/analysis/jurisprudence` - Jurisprudência

## 🐛 Troubleshooting

### Erro: Conexão recusada ao banco
```bash
# Verifique se PostgreSQL está rodando
psql -U postgres -h localhost

# Ou use Docker
docker-compose up postgres
```

### Erro: ANTHROPIC_API_KEY não encontrada
- Copie `.env.example` para `.env`
- Adicione sua chave da API do Anthropic
- Reinicie o servidor

### Porta já em uso
```bash
# Mude a porta no .env
PORT=5001  # ou outra porta disponível
```

## 📖 Próximos Passos

1. **Autenticação**: Implementar JWT e login
2. **Integração PJe**: Conectar com sistemas de tribunal
3. **Testes**: Adicionar suite de testes
4. **Deploy**: Configurar CI/CD e deploy para produção
5. **Mobile**: Criar versão mobile

## 💡 Dicas de Desenvolvimento

- Use `npm run dev` para development com hot-reload
- Verifique tipos TypeScript: `tsc --noEmit`
- Linte o código: `npm run lint`
- Formato de código: Configure ESLint/Prettier

## 📞 Suporte

- Documentação: Veja [README.md](./README.md)
- Issues: Reporte problemas no GitHub
- Contribuições: Pull requests são bem-vindas!

---

**Pronto para começar?** Execute `docker-compose up` e acesse http://localhost:5173! 🎉
