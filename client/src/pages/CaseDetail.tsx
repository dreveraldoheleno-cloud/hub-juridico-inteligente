import { useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import axios from 'axios';
import {
  Calendar,
  MapPin,
  Users,
  FileText,
  BarChart3,
  Clock,
} from 'lucide-react';

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:5000/api';

export default function CaseDetail() {
  const { id } = useParams<{ id: string }>();

  const { data: caseData, isLoading } = useQuery({
    queryKey: ['case', id],
    queryFn: () =>
      axios.get(`${API_URL}/cases/${id}`).then((res) => res.data),
  });

  const { data: timeline } = useQuery({
    queryKey: ['caseTimeline', id],
    queryFn: () =>
      axios.get(`${API_URL}/cases/${id}/timeline`).then((res) => res.data),
  });

  const { data: deadlines } = useQuery({
    queryKey: ['caseDeadlines', id],
    queryFn: () =>
      axios.get(`${API_URL}/cases/${id}/deadlines`).then((res) => res.data),
  });

  if (isLoading) return <div className="text-center py-12">Carregando...</div>;

  if (!caseData)
    return <div className="text-center py-12">Caso não encontrado</div>;

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="bg-white p-6 rounded-lg border border-gray-200">
        <div className="flex items-start justify-between">
          <div>
            <h1 className="text-3xl font-bold text-gray-800">
              {caseData.title}
            </h1>
            <p className="text-gray-500 mt-2">
              {caseData.process_number || 'Sem número de processo'}
            </p>
          </div>
          <span
            className={`px-4 py-2 rounded-full font-medium ${
              caseData.status === 'ativo'
                ? 'bg-green-100 text-green-800'
                : caseData.status === 'resolvido'
                  ? 'bg-blue-100 text-blue-800'
                  : 'bg-yellow-100 text-yellow-800'
            }`}
          >
            {caseData.status}
          </span>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Main Info */}
        <div className="lg:col-span-2 space-y-6">
          {/* Details */}
          <div className="bg-white p-6 rounded-lg border border-gray-200">
            <h2 className="text-lg font-semibold text-gray-800 mb-4">
              Informações do Caso
            </h2>
            <div className="grid grid-cols-2 gap-4">
              <div className="flex items-start gap-3">
                <Users className="w-5 h-5 text-blue-500 mt-1" />
                <div>
                  <p className="text-gray-500 text-sm">Autor</p>
                  <p className="font-medium text-gray-800">
                    {caseData.plaintiff || '-'}
                  </p>
                </div>
              </div>
              <div className="flex items-start gap-3">
                <Users className="w-5 h-5 text-red-500 mt-1" />
                <div>
                  <p className="text-gray-500 text-sm">Réu</p>
                  <p className="font-medium text-gray-800">
                    {caseData.defendant || '-'}
                  </p>
                </div>
              </div>
              <div className="flex items-start gap-3">
                <MapPin className="w-5 h-5 text-green-500 mt-1" />
                <div>
                  <p className="text-gray-500 text-sm">Tribunal</p>
                  <p className="font-medium text-gray-800">
                    {caseData.court || '-'}
                  </p>
                </div>
              </div>
              <div className="flex items-start gap-3">
                <Calendar className="w-5 h-5 text-purple-500 mt-1" />
                <div>
                  <p className="text-gray-500 text-sm">Aberto em</p>
                  <p className="font-medium text-gray-800">
                    {new Date(caseData.created_at).toLocaleDateString('pt-BR')}
                  </p>
                </div>
              </div>
            </div>
          </div>

          {/* Timeline */}
          <div className="bg-white p-6 rounded-lg border border-gray-200">
            <h2 className="text-lg font-semibold text-gray-800 mb-4">
              Cronologia do Caso
            </h2>
            <div className="space-y-4">
              {timeline?.length ? (
                timeline.map((event: any, index: number) => (
                  <div key={index} className="flex gap-4">
                    <div className="flex flex-col items-center">
                      <div className="w-3 h-3 bg-blue-500 rounded-full"></div>
                      {index !== timeline.length - 1 && (
                        <div className="w-1 h-12 bg-gray-300"></div>
                      )}
                    </div>
                    <div>
                      <p className="font-medium text-gray-800">
                        {event.event_type}
                      </p>
                      <p className="text-gray-600 text-sm">
                        {event.description}
                      </p>
                      <p className="text-gray-400 text-xs mt-1">
                        {new Date(event.event_date).toLocaleDateString(
                          'pt-BR'
                        )}
                      </p>
                    </div>
                  </div>
                ))
              ) : (
                <p className="text-gray-500">Sem eventos registrados</p>
              )}
            </div>
          </div>
        </div>

        {/* Sidebar */}
        <div className="space-y-6">
          {/* Deadlines */}
          <div className="bg-white p-6 rounded-lg border border-gray-200">
            <h2 className="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
              <Clock size={20} />
              Prazos
            </h2>
            <div className="space-y-3">
              {deadlines?.length ? (
                deadlines
                  .slice(0, 5)
                  .map((deadline: any, index: number) => (
                    <div
                      key={index}
                      className="p-3 bg-gray-50 rounded border border-gray-200"
                    >
                      <p className="font-medium text-gray-800 text-sm">
                        {deadline.description}
                      </p>
                      <p className="text-gray-600 text-xs mt-1">
                        {new Date(deadline.due_date).toLocaleDateString(
                          'pt-BR'
                        )}
                      </p>
                      <span
                        className={`inline-block mt-2 px-2 py-1 rounded text-xs font-medium ${
                          deadline.priority === 'crítica'
                            ? 'bg-red-100 text-red-800'
                            : deadline.priority === 'alta'
                              ? 'bg-orange-100 text-orange-800'
                              : 'bg-blue-100 text-blue-800'
                        }`}
                      >
                        {deadline.priority}
                      </span>
                    </div>
                  ))
              ) : (
                <p className="text-gray-500 text-sm">Sem prazos</p>
              )}
            </div>
          </div>

          {/* AI Analysis Button */}
          <div className="bg-gradient-to-br from-blue-50 to-blue-100 p-6 rounded-lg border border-blue-200">
            <h3 className="text-lg font-semibold text-blue-900 mb-3 flex items-center gap-2">
              <BarChart3 size={20} />
              Análise IA
            </h3>
            <p className="text-blue-800 text-sm mb-4">
              Obtenha análise inteligente do caso com recomendações estratégicas
            </p>
            <button className="w-full bg-blue-600 hover:bg-blue-700 text-white py-2 rounded-lg transition font-medium">
              Analisar Caso
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
