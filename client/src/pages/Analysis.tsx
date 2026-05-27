import { useState } from 'react';
import { useMutation } from '@tanstack/react-query';
import axios from 'axios';
import { Brain, Loader, Send } from 'lucide-react';

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:5000/api';

export default function Analysis() {
  const [analysisType, setAnalysisType] = useState('case');
  const [input, setInput] = useState('');
  const [result, setResult] = useState<any>(null);

  const caseMutation = useMutation({
    mutationFn: (data: any) =>
      axios.post(`${API_URL}/analysis/case`, data).then((res) => res.data),
    onSuccess: (data) => setResult(data.data),
  });

  const docMutation = useMutation({
    mutationFn: (data: any) =>
      axios.post(`${API_URL}/analysis/summarize`, data).then((res) => res.data),
    onSuccess: (data) => setResult(data.data),
  });

  const strategyMutation = useMutation({
    mutationFn: (data: any) =>
      axios.post(`${API_URL}/analysis/strategy`, data).then((res) => res.data),
    onSuccess: (data) => setResult(data.data),
  });

  const jurisprudenceMutation = useMutation({
    mutationFn: (data: any) =>
      axios
        .post(`${API_URL}/analysis/jurisprudence`, data)
        .then((res) => res.data),
    onSuccess: (data) => setResult(data.data),
  });

  const handleAnalyze = async () => {
    if (!input.trim()) return;

    switch (analysisType) {
      case 'case':
        caseMutation.mutate({
          caseType: 'civil',
          legalIssue: input,
          parties: [],
          documents: [],
        });
        break;
      case 'document':
        docMutation.mutate({ documentText: input });
        break;
      case 'strategy':
        strategyMutation.mutate({ caseContext: input });
        break;
      case 'jurisprudence':
        jurisprudenceMutation.mutate({ legalIssue: input });
        break;
    }
  };

  const isLoading =
    caseMutation.isPending ||
    docMutation.isPending ||
    strategyMutation.isPending ||
    jurisprudenceMutation.isPending;

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center gap-3">
        <Brain className="w-8 h-8 text-blue-600" />
        <h1 className="text-3xl font-bold text-gray-800">Análise Inteligente</h1>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Sidebar */}
        <div className="bg-white p-6 rounded-lg border border-gray-200 h-fit">
          <h2 className="text-lg font-semibold text-gray-800 mb-4">
            Tipo de Análise
          </h2>
          <div className="space-y-2">
            {[
              { id: 'case', label: 'Análise de Caso' },
              { id: 'document', label: 'Resumo de Documento' },
              { id: 'strategy', label: 'Estratégia' },
              { id: 'jurisprudence', label: 'Jurisprudência' },
            ].map((type) => (
              <label key={type.id} className="flex items-center gap-3 p-3 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50">
                <input
                  type="radio"
                  name="analysisType"
                  value={type.id}
                  checked={analysisType === type.id}
                  onChange={(e) => setAnalysisType(e.target.value)}
                  className="w-4 h-4"
                />
                <span className="text-gray-700">{type.label}</span>
              </label>
            ))}
          </div>
        </div>

        {/* Main Content */}
        <div className="lg:col-span-2 space-y-6">
          {/* Input */}
          <div className="bg-white p-6 rounded-lg border border-gray-200">
            <label className="block text-sm font-semibold text-gray-700 mb-3">
              {analysisType === 'case' && 'Descreva a questão jurídica'}
              {analysisType === 'document' && 'Cole o documento para resumir'}
              {analysisType === 'strategy' && 'Descreva o contexto do caso'}
              {analysisType === 'jurisprudence' &&
                'Qual é a questão jurídica?'}
            </label>
            <textarea
              value={input}
              onChange={(e) => setInput(e.target.value)}
              placeholder="Digite aqui..."
              rows={6}
              className="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 resize-none"
            />
            <button
              onClick={handleAnalyze}
              disabled={isLoading || !input.trim()}
              className="mt-4 flex items-center gap-2 px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg disabled:opacity-50 transition"
            >
              {isLoading ? (
                <>
                  <Loader className="animate-spin" size={20} />
                  Analisando...
                </>
              ) : (
                <>
                  <Send size={20} />
                  Analisar
                </>
              )}
            </button>
          </div>

          {/* Results */}
          {result && (
            <div className="bg-gradient-to-br from-blue-50 to-blue-100 p-6 rounded-lg border border-blue-200">
              <h3 className="text-lg font-semibold text-blue-900 mb-4">
                Resultado da Análise
              </h3>
              <div className="bg-white p-4 rounded-lg space-y-4">
                {analysisType === 'case' && (
                  <>
                    <div>
                      <h4 className="font-semibold text-gray-800 mb-2">
                        Resumo
                      </h4>
                      <p className="text-gray-700">{result.summary}</p>
                    </div>
                    <div>
                      <h4 className="font-semibold text-gray-800 mb-2">
                        Avaliação de Risco
                      </h4>
                      <p className="text-gray-700">{result.riskAssessment}</p>
                    </div>
                  </>
                )}
                {analysisType === 'document' && (
                  <div>
                    <h4 className="font-semibold text-gray-800 mb-2">
                      Resumo
                    </h4>
                    <p className="text-gray-700">{result.summary}</p>
                  </div>
                )}
                {analysisType === 'strategy' && (
                  <div>
                    <h4 className="font-semibold text-gray-800 mb-2">
                      Estratégias Sugeridas
                    </h4>
                    <ul className="space-y-2">
                      {result.suggestions?.map(
                        (suggestion: string, i: number) => (
                          <li
                            key={i}
                            className="flex gap-2 text-gray-700"
                          >
                            <span className="text-blue-600 font-bold">
                              •
                            </span>
                            {suggestion}
                          </li>
                        )
                      )}
                    </ul>
                  </div>
                )}
                {analysisType === 'jurisprudence' && (
                  <div>
                    <h4 className="font-semibold text-gray-800 mb-2">
                      Jurisprudências Relevantes
                    </h4>
                    <ul className="space-y-2">
                      {result.jurisprudence?.map(
                        (juri: string, i: number) => (
                          <li key={i} className="text-gray-700 text-sm">
                            {juri}
                          </li>
                        )
                      )}
                    </ul>
                  </div>
                )}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
