import { apiService } from './base'

export const clientCollectionsApi = {
  create: (workspaceId, data) => apiService.post(`/open/workspaces/${workspaceId}/client-collections`, data),
  dashboard: (formId) => apiService.get(`/open/forms/${formId}/client-collection`),

  // The capability is in the body rather than the request URL.
  status: (token) => apiService.post('/client-collection/status', { token }, { retry: 0 }),
  save: (data) => apiService.post('/client-collection/save', data, { retry: 0 }),
}
