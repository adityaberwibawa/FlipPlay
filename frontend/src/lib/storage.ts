import type { Role, User } from './types';

const TOKEN_KEY = 'flipplay.access_token';
const ROLE_KEY = 'flipplay.role';
const USER_KEY = 'flipplay.user';

function hasStorage(): boolean {
	return typeof window !== 'undefined' && typeof window.localStorage !== 'undefined';
}

export function getStoredToken(): string | null {
	if (!hasStorage()) return null;
	return window.localStorage.getItem(TOKEN_KEY);
}

export function getStoredRole(): Role | null {
	if (!hasStorage()) return null;
	const role = window.localStorage.getItem(ROLE_KEY);
	return role === 'user' || role === 'creator' ? role : null;
}

export function getStoredUser(): User | null {
	if (!hasStorage()) return null;
	const raw = window.localStorage.getItem(USER_KEY);
	if (!raw) return null;
	try {
		return JSON.parse(raw) as User;
	} catch {
		return null;
	}
}

export function storeSession(token: string, user: User): void {
	if (!hasStorage()) return;
	window.localStorage.setItem(TOKEN_KEY, token);
	window.localStorage.setItem(ROLE_KEY, user.role);
	window.localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearStoredSession(): void {
	if (!hasStorage()) return;
	window.localStorage.removeItem(TOKEN_KEY);
	window.localStorage.removeItem(ROLE_KEY);
	window.localStorage.removeItem(USER_KEY);
}
