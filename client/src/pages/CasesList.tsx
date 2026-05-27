import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Search, Filter, Plus, ExternalLink } from 'lucide-react';
import { useQuery } from '@tanstack/react-query';
import axios from 'axios';

const API_URL = import.meta.env.VITE_API_URL || 'http://localhost:5000/api';

interface Case {
  id: string;
  title: string;
  process_number?: string;
  case_type: string;
  status: string;
  plaintiff?: string;
  defendant?: string;
  created_at: string;
}

export default function CasesList() {
  const [searchTerm, setSearchTerm] = useState('');
  const [filterStatus, setFilterStatus] = useState('todos');
  const [filterType, setFilterType] = useState('todos');

  const { data, isLoading } = useQuery({
    queryKey: ['cases', filterStatus, filterType],
    queryFn: () =>
      axios
        .get(`${API_URL}/cases`, {
          params: {
            status: filterStatus !== 'todos' ? filterStatus : undefined,
            case_type: filterType !== 'todos' ? filterType : undefined,
          },
        })
        .then((res) => res.data),
  });

  const cases: Case[] = data?.data || [];

  const filteredCases = cases.filter(
    (c) =>
      c.title.toLowerCase().includes(searchTerm.toLowerCase()) ||
      c.plaintiff?.toLowerCase().includes(searchTerm.toLowerCase())
  );

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex items-center justify-between">
        <h2 className="text-3xl font-bold text-gray-800">Casos</h2>
        <Link
          to="/cases/new"
          className="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition"
        >
          <Plus size={20} />
          Novo Caso
        </Link>
      </div>

      {/* Filters */}
      <div className="bg-white p-6 rounded-lg border border-gray-200 space-y-4">
        <div className="flex items-center gap-4">
          <div className="flex-1 relative">
            <Search className="absolute left-3 top-3 text-gray-400" size={20} />
            <input
              type="text"
              placeholder="Buscar por título, partes..."
              className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              value={searchTerm}
              onChange={(e) => setSearchTerm(e.target.value)}
            />
          </div>
          <Filter size={20} className="text-gray-400" />
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <select
            className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
            value={filterStatus}
            onChange={(e) => setFilterStatus(e.target.value)}
          >
            <option value="todos">Todos os status</option>
            <option value="aberto">Aberto</option>
            <option value="ativo">Ativo</option>
            <option value="aguardando">Aguardando</option>
            <option value="resolvido">Resolvido</option>
          </select>

          <select
            className="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
            value={filterType}
            onChange={(e) => setFilterType(e.target.value)}
          >
            <option value="todos">Todos os tipos</option>
            <option value="civil">Civil</option>
            <option value="criminal">Criminal</option>
            <option value="trabalhista">Trabalhista</option>
            <option value="administrativo">Administrativo</option>
          </select>
        </div>
      </div>

      {/* Cases Table */}
      <div className="bg-white rounded-lg border border-gray-200 overflow-hidden">
        {isLoading ? (
          <div className="p-8 text-center text-gray-500">Carregando...</div>
        ) : filteredCases.length === 0 ? (
          <div className="p-8 text-center text-gray-500">
            Nenhum caso encontrado
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50 border-b border-gray-200">
                <tr>
                  <th className="text-left py-4 px-6 font-semibold text-gray-700">
                    Título
                  </th>
                  <th className="text-left py-4 px-6 font-semibold text-gray-700">
                    Processo
                  </th>
                  <th className="text-left py-4 px-6 font-semibold text-gray-700">
                    Tipo
                  </th>
                  <th className="text-left py-4 px-6 font-semibold text-gray-700">
                    Partes
                  </th>
                  <th className="text-left py-4 px-6 font-semibold text-gray-700">
                    Status
                  </th>
                  <th className="text-center py-4 px-6 font-semibold text-gray-700">
                    Ações
                  </th>
                </tr>
              </thead>
              <tbody>
                {filteredCases.map((c) => (
                  <tr
                    key={c.id}
                    className="border-b border-gray-100 hover:bg-gray-50 transition"
                  >
                    <td className="py-4 px-6">
                      <p className="font-medium text-gray-800">{c.title}</p>
                    </td>
                    <td className="py-4 px-6 text-gray-600">
                      {c.process_number || '-'}
                    </td>
                    <td className="py-4 px-6">
                      <span className="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm">
                        {c.case_type}
                      </span>
                    </td>
                    <td className="py-4 px-6 text-gray-600">
                      {c.plaintiff || '-'}
                    </td>
                    <td className="py-4 px-6">
                      <span
                        className={`px-3 py-1 rounded-full text-sm font-medium ${
                          c.status === 'ativo'
                            ? 'bg-green-100 text-green-800'
                            : c.status === 'resolvido'
                              ? 'bg-blue-100 text-blue-800'
                              : 'bg-yellow-100 text-yellow-800'
                        }`}
                      >
                        {c.status}
                      </span>
                    </td>
                    <td className="py-4 px-6 text-center">
                      <Link
                        to={`/cases/${c.id}`}
                        className="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 transition"
                      >
                        <ExternalLink size={16} />
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
