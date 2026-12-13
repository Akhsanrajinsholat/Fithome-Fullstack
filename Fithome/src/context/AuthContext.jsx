import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useState,
} from 'react';

import {
  getCurrentUser,
  logoutUser,
} from '../utils/phpApiService';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(undefined);
  const [isAdmin, setIsAdmin] = useState(false);
  const [loading, setLoading] = useState(true);

  const refreshSession = useCallback(async () => {
    try {
      const data = await getCurrentUser();
      const currentUser = data?.user ?? data?.data?.user ?? data;

      if (currentUser?.id) {
        setUser(currentUser);
        setIsAdmin(currentUser.role === 'admin');
        return currentUser;
      }

      setUser(null);
      setIsAdmin(false);
      return null;
    } catch (error) {
      console.error('Gagal memeriksa sesi:', error);
      return null;
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    refreshSession();
  }, [refreshSession]);

  useEffect(() => {
    const handlePageShow = (event) => {
      if (event.persisted) {
        setLoading(true);
        refreshSession();
      }
    };

    window.addEventListener('pageshow', handlePageShow);

    return () => {
      window.removeEventListener('pageshow', handlePageShow);
    };
  }, [refreshSession]);

  const logout = useCallback(async () => {
    try {
      await logoutUser();
    } finally {
      setUser(null);
      setIsAdmin(false);
      setLoading(false);
    }
  }, []);

  return (
    <AuthContext.Provider
      value={{
        user,
        loading,
        isAdmin,
        setUser,
        setIsAdmin,
        refreshSession,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}