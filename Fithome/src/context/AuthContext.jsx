
import { createContext, useContext, useEffect, useState } from 'react';
import { getCurrentUser } from '../utils/phpApiService';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(undefined);
  const [isAdmin, setIsAdmin] = useState(false);

  useEffect(() => {
    let mounted = true;

    async function checkSession() {
      try {
        const data = await getCurrentUser();
        const currentUser = data?.user ?? data;

        if (mounted) {
          setUser(currentUser);
          setIsAdmin(currentUser?.role === 'admin');
        }
      } catch (error) {
        if (mounted) {
          setUser(null);
          setIsAdmin(false);
        }
      }
    }

    checkSession();

    return () => {
      mounted = false;
    };
  }, []);

  return (
    <AuthContext.Provider
      value={{
        user,
        loading: user === undefined,
        isAdmin,
        setUser,
        setIsAdmin,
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
