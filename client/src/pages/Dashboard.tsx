import { useQuery } from '@tanstack/react-query';
import {
  BarChart,
  Bar,
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
} from 'recharts';
import {
  AlertCircle,
  Clock,
  CheckCircle,
  TrendingUp,
  Plus,
} from 'lucide-react';
import { Link } from 'react-router-dom';
import axios from 'axios';

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:5000/api';

interface CaseStats {
  total_cases: number;
  open_cases: number;
  active_cases: number;
  resolved_cases: number;
}

export default function Dashboard() {
  const { data: stats, isLoading } = useQuery<CaseStats>({
    queryKey: ['caseStats'],
    queryFn: () => axios.get(`${API_URL}/cases/stats`).then((res) => res.data),
  });

  const mockCases = [
    {
      id: '1',
      title: 'Ação Indenizatória - Acidente de Trabalho',
      status: 'ativo',
      plaintiff: 'João Silva',
      deadline: '2026-06-15',
      priority: 'alta',
    },
    {
      id: '2',
      title: 'Divórcio Litigioso - Partilha de Bens',
      status: 'ativo',
      plaintiff: 'Maria Santos',
      deadline: '2026-06-22',
      priority: 'média',
    },
    {
      id: '3',
      title: 'Cobrança de Dívida - Pessoa Jurídica',
      status: 'aguardando',
      plaintiff: 'Empresa XYZ Ltda',
      deadline: '2026-07-10',
      priority: 'baixa',
    },
  ];

  const alertCount = 5;
  const pendingDeadlines = 12;

  const caseDistribution = [
    { name: 'Abertos', value: stats?.open_cases || 0, color: '#3b82f6' },
    { name: 'Ativos', value: stats?.active_cases || 0, color: '#10b981' },
    { name: 'Resolvidos', value: stats?.resolved_cases || 0, color: '#8b5cf6' },
  ];

  const performanceData = [
    { mes: 'Jan', resolvidos: 4, pendentes: 8 },
    { mes: 'Fev', resolvidos: 3, pendentes: 10 },
    { mes: 'Mar', resolvidos: 6, pendentes: 8 },
    { mes: 'Abr', resolvidos: 5, pendentes: 7 },
    { mes: 'Mai', resolvidos: 8, pendentes: 5 },
  ];

  if (isLoading) {
    return <div className="text-center py-12">Carregando...</div>;
  }

  return (
    <div className="space-y-8">
      {/* Header com CTA */}
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-3xl font-bold text-gray-800">Dashboard</h2>
          <p className="text-gray-500 mt-1">
            Visão geral de seus casos e processos
          </p>
        </div>
        <Link
          to="/cases/new"
          className="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition"
        >
          <Plus size={20} />
          Novo Caso
        </Link>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div className="bg-white p-6 rounded-lg border border-gray-200 hover:shadow-lg transition">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-gray-500 text-sm">Total de Casos</p>
              <p className="text-3xl font-bold text-gray-800 mt-2">
                {stats?.total_cases || 0}
              </p>
            </div>
            <TrendingUp className="w-10 h-10 text-blue-400" />
          </div>
        </div>

        <div className="bg-white p-6 rounded-lg border border-gray-200 hover:shadow-lg transition">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-gray-500 text-sm">Casos Ativos</p>
              <p className="text-3xl font-bold text-green-600 mt-2">
                {stats?.active_cases || 0}
              </p>
            </div>
            <CheckCircle className="w-10 h-10 text-green-400" />
          </div>
        </div>

        <div className="bg-white p-6 rounded-lg border border-gray-200 hover:shadow-lg transition">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-gray-500 text-sm">Prazos Próximos</p>
              <p className="text-3xl font-bold text-orange-600 mt-2">
                {pendingDeadlines}
              </p>
            </div>
            <Clock className="w-10 h-10 text-orange-400" />
          </div>
        </div>

        <div className="bg-white p-6 rounded-lg border border-gray-200 hover:shadow-lg transition">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-gray-500 text-sm">Alertas</p>
              <p className="text-3xl font-bold text-red-600 mt-2">
                {alertCount}
              </p>
            </div>
            <AlertCircle className="w-10 h-10 text-red-400" />
          </div>
        </div>
      </div>

      {/* Charts */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Pie Chart */}
        <div className="bg-white p-6 rounded-lg border border-gray-200">
          <h3 className="text-lg font-semibold text-gray-800 mb-4">
            Distribuição de Casos
          </h3>
          <ResponsiveContainer width="100%" height={250}>
            <PieChart>
              <Pie
                data={caseDistribution}
                cx="50%"
                cy="50%"
                labelLine={false}
                label={({ name, value }) => `${name}: ${value}`}
                outerRadius={80}
                fill="#8884d8"
                dataKey="value"
              >
                {caseDistribution.map((entry, index) => (
                  <Cell key={`cell-${index}`} fill={entry.color} />
                ))}
              </Pie>
              <Tooltip />
            </PieChart>
          </ResponsiveContainer>
        </div>

        {/* Line Chart */}
        <div className="bg-white p-6 rounded-lg border border-gray-200 lg:col-span-2">
          <h3 className="text-lg font-semibold text-gray-800 mb-4">
            Performance - Últimos 5 Meses
          </h3>
          <ResponsiveContainer width="100%" height={250}>
            <LineChart data={performanceData}>
              <CartesianGrid strokeDasharray="3 3" />
              <XAxis dataKey="mes" />
              <YAxis />
              <Tooltip />
              <Legend />
              <Line
                type="monotone"
                dataKey="resolvidos"
                stroke="#10b981"
                strokeWidth={2}
              />
              <Line
                type="monotone"
                dataKey="pendentes"
                stroke="#ef4444"
                strokeWidth={2}
              />
            </LineChart>
          </ResponsiveContainer>
        </div>
      </div>

      {/* Recent Cases */}
      <div className="bg-white p-6 rounded-lg border border-gray-200">
        <h3 className="text-lg font-semibold text-gray-800 mb-4">
          Casos Recentes
        </h3>
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead>
              <tr className="border-b border-gray-200">
                <th className="text-left py-3 px-4 font-semibold text-gray-700">
                  Caso
                </th>
                <th className="text-left py-3 px-4 font-semibold text-gray-700">
                  Partes
                </th>
                <th className="text-left py-3 px-4 font-semibold text-gray-700">
                  Status
                </th>
                <th className="text-left py-3 px-4 font-semibold text-gray-700">
                  Prazo
                </th>
                <th className="text-left py-3 px-4 font-semibold text-gray-700">
                  Prioridade
                </th>
              </tr>
            </thead>
            <tbody>
              {mockCases.map((c) => (
                <tr key={c.id} className="border-b border-gray-100 hover:bg-gray-50">
                  <td className="py-3 px-4">
                    <Link
                      to={`/cases/${c.id}`}
                      className="text-blue-600 hover:underline font-medium"
                    >
                      {c.title}
                    </Link>
                  </td>
                  <td className="py-3 px-4 text-gray-600">{c.plaintiff}</td>
                  <td className="py-3 px-4">
                    <span
                      className={`px-3 py-1 rounded-full text-sm font-medium ${
                        c.status === 'ativo'
                          ? 'bg-green-100 text-green-800'
                          : 'bg-yellow-100 text-yellow-800'
                      }`}
                    >
                      {c.status}
                    </span>
                  </td>
                  <td className="py-3 px-4 text-gray-600">{c.deadline}</td>
                  <td className="py-3 px-4">
                    <span
                      className={`px-3 py-1 rounded text-sm font-medium ${
                        c.priority === 'alta'
                          ? 'bg-red-100 text-red-800'
                          : c.priority === 'média'
                            ? 'bg-orange-100 text-orange-800'
                            : 'bg-blue-100 text-blue-800'
                      }`}
                    >
                      {c.priority}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Link
          to="/cases"
          className="text-blue-600 hover:underline mt-4 inline-block"
        >
          Ver todos os casos →
        </Link>
      </div>
    </div>
  );
}
