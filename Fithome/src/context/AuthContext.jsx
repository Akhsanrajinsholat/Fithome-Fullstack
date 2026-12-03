import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { getCurrentUser, logoutUser } from '../utils/phpApiService';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(undefined);
  const [isAdmin, setIsAdmin] = useState(false);

    const refreshSession = useCallback(async () => {
      try {
        const data = await getCurrentUser();
        const currentUser = data?.user ?? data;

            if (currentUser && currentUser.id) {
              setUser(currentUser);
              setIsAdmin(currentUser.role === 'admin');
              return currentUser;
            }

          setUser(null);
          setIsAdmin(false);
          return null;
        } catch {
          setUser(null);
          setIsAdmin(false);
          return null;
        }
      }, []);

    useEffect(() => {
      refreshSession();
    }, [refreshSession]);

      // Validasi ulang sesi saat halaman dipulihkan dari bfcache (misal tombol Back setelah logout)
      useEffect(() => {
        const handlePageShow = (event) => {
          if (event.persisted) {
            refreshSession();
          }
        };
        window.addEventListener('pageshow', handlePageShow);
        return () => window.removeEventListener('pageshow', handlePageShow);
      }, [refreshSession]);

      const logout = useCallback(async () => {
        try {
          await logoutUser();
        } finally {
          setUser(null);
          setIsAdmin(false);
        }
      }, []);

      return (
        <AuthContext.Provider
          value={{
            user,
            loading: user === undefined,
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

    // eslint-disable-next-line react-refresh/only-export-components
    export function useAuth() {
      return useContext(AuthContext);
    }
