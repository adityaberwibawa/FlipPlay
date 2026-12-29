import { api, ApiError } from './api';
import {
	clearStoredSession,
	getStoredRole,
	getStoredToken,
	getStoredUser,
	storeSession
} from './storage';
import type { Role, User } from './types';

interface AuthState {
	token: string | null;
	role: Role | null;
	user: User | null;
	ready: boolean;
}

export const auth = $state<AuthState>({
	token: null,
	role: null,
	user: null,
	ready: false
});

function hydrate(): void {
	if (typeof window === 'undefined') return;
	auth.token = getStoredToken();
	auth.role = getStoredRole();
	auth.user = getStoredUser();
}

hydrate();

export function setSession(token: string, user: User): void {
	auth.token = token;
	auth.role = user.role;
	auth.user = user;
	auth.ready = true;
	storeSession(token, user);
}

export function clearSession(): void {
	auth.token = null;
	auth.role = null;
	auth.user = null;
	auth.ready = true;
	clearStoredSession();
}

export async function validateSession(): Promise<void> {
	if (!auth.token) {
		auth.ready = true;
		return;
	}
	try {
		const user = await api.me();
		auth.user = user;
		auth.role = user.role;
		if (auth.token) storeSession(auth.token, user);
	} catch (error) {
		if (error instanceof ApiError && error.status === 401) {
			clearSession();
		}
	} finally {
		auth.ready = true;
	}
}
