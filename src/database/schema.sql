-- Create database
-- CREATE DATABASE hub_juridico;

-- Users table
CREATE TABLE IF NOT EXISTS users (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  email VARCHAR(255) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(255) NOT NULL,
  role VARCHAR(50) NOT NULL DEFAULT 'advogado', -- advogado, parajuridico, gerente, admin
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Cases table
CREATE TABLE IF NOT EXISTS cases (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  process_number VARCHAR(50) UNIQUE,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  case_type VARCHAR(100) NOT NULL, -- civil, criminal, trabalhista, etc
  status VARCHAR(50) NOT NULL DEFAULT 'aberto', -- aberto, ativo, aguardando, resolvido, arquivado
  plaintiff VARCHAR(255),
  defendant VARCHAR(255),
  court VARCHAR(255),
  judge VARCHAR(255),
  forum VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  created_by UUID REFERENCES users(id),
  assigned_to UUID REFERENCES users(id)
);

-- Case events/timeline
CREATE TABLE IF NOT EXISTS case_events (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  case_id UUID NOT NULL REFERENCES cases(id) ON DELETE CASCADE,
  event_type VARCHAR(100) NOT NULL, -- sentenca, despacho, recurso, etc
  description TEXT,
  event_date DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Deadlines
CREATE TABLE IF NOT EXISTS deadlines (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  case_id UUID NOT NULL REFERENCES cases(id) ON DELETE CASCADE,
  description VARCHAR(255) NOT NULL,
  due_date DATE NOT NULL,
  deadline_type VARCHAR(50) NOT NULL, -- recurso, petição, comparecimento, etc
  status VARCHAR(50) NOT NULL DEFAULT 'pendente', -- pendente, cumprido, vencido
  priority VARCHAR(50) DEFAULT 'normal', -- baixa, normal, alta, crítica
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Documents
CREATE TABLE IF NOT EXISTS documents (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  case_id UUID NOT NULL REFERENCES cases(id) ON DELETE CASCADE,
  title VARCHAR(255) NOT NULL,
  document_type VARCHAR(100), -- petição, parecer, contrato, etc
  file_path VARCHAR(500),
  content TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  uploaded_by UUID REFERENCES users(id)
);

-- AI Analysis results (cache)
CREATE TABLE IF NOT EXISTS ai_analyses (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  case_id UUID NOT NULL REFERENCES cases(id) ON DELETE CASCADE,
  analysis_type VARCHAR(50), -- case_analysis, document_summary, strategy
  result JSONB NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Legal research/jurisprudence
CREATE TABLE IF NOT EXISTS jurisprudence (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  title VARCHAR(255) NOT NULL,
  tribunal VARCHAR(100), -- STF, STJ, TJSP, etc
  decision_date DATE,
  legal_issue VARCHAR(255),
  summary TEXT,
  relevance_score INTEGER, -- 1-10
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Case jurisprudence associations
CREATE TABLE IF NOT EXISTS case_jurisprudence (
  case_id UUID REFERENCES cases(id) ON DELETE CASCADE,
  jurisprudence_id UUID REFERENCES jurisprudence(id) ON DELETE CASCADE,
  PRIMARY KEY (case_id, jurisprudence_id)
);

-- Activity log
CREATE TABLE IF NOT EXISTS activity_log (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  user_id UUID REFERENCES users(id),
  entity_type VARCHAR(100), -- case, document, deadline
  entity_id UUID,
  action VARCHAR(50), -- create, update, delete, view
  details JSONB,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes
CREATE INDEX idx_cases_status ON cases(status);
CREATE INDEX idx_cases_created_by ON cases(created_by);
CREATE INDEX idx_cases_assigned_to ON cases(assigned_to);
CREATE INDEX idx_case_events_case_id ON case_events(case_id);
CREATE INDEX idx_deadlines_case_id ON deadlines(case_id);
CREATE INDEX idx_deadlines_status ON deadlines(status);
CREATE INDEX idx_deadlines_due_date ON deadlines(due_date);
CREATE INDEX idx_documents_case_id ON documents(case_id);
CREATE INDEX idx_ai_analyses_case_id ON ai_analyses(case_id);
CREATE INDEX idx_activity_user_id ON activity_log(user_id);
CREATE INDEX idx_activity_entity ON activity_log(entity_type, entity_id);

-- Comments/notes on cases
CREATE TABLE IF NOT EXISTS case_notes (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  case_id UUID NOT NULL REFERENCES cases(id) ON DELETE CASCADE,
  content TEXT NOT NULL,
  author_id UUID REFERENCES users(id),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Parties involved in case
CREATE TABLE IF NOT EXISTS case_parties (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  case_id UUID NOT NULL REFERENCES cases(id) ON DELETE CASCADE,
  name VARCHAR(255) NOT NULL,
  role VARCHAR(50), -- autor, réu, terceiro, etc
  contact VARCHAR(255),
  address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_case_parties_case_id ON case_parties(case_id);
