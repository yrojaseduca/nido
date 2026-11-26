import { apiRequest } from './api';

export function fetchBalance(workspaceId) {
    return apiRequest(`/workspaces/${workspaceId}/balance`);
}
