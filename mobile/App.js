import { StatusBar } from 'expo-status-bar';
import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, Linking, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { WebView } from 'react-native-webview';
import { START_URL, staysInApp } from './navigation';

export default function App() {
    const webView = useRef(null);
    const canGoBack = useRef(false);
    const [hasFailed, setHasFailed] = useState(false);

    useEffect(() => {
        const subscription = BackHandler.addEventListener('hardwareBackPress', () => {
            if (!canGoBack.current) {
                return false;
            }

            webView.current?.goBack();

            return true;
        });

        return () => subscription.remove();
    }, []);

    const handleRequest = ({ url }) => {
        if (staysInApp(url)) {
            return true;
        }

        Linking.openURL(url).catch(() => {});

        return false;
    };

    const retry = () => {
        canGoBack.current = false;
        setHasFailed(false);
    };

    return (
        <SafeAreaProvider>
            <SafeAreaView style={styles.screen}>
                <StatusBar style="light" />
                {hasFailed ? (
                    <View style={styles.center}>
                        <Text style={styles.message}>Nu ne putem conecta. Verifică internetul.</Text>
                        <Pressable style={styles.button} onPress={retry}>
                            <Text style={styles.buttonText}>Încearcă din nou</Text>
                        </Pressable>
                    </View>
                ) : (
                    <WebView
                        ref={webView}
                        source={{ uri: START_URL }}
                        style={styles.screen}
                        originWhitelist={['*']}
                        setSupportMultipleWindows={false}
                        onShouldStartLoadWithRequest={handleRequest}
                        onNavigationStateChange={(state) => {
                            canGoBack.current = state.canGoBack;
                        }}
                        onError={() => setHasFailed(true)}
                        startInLoadingState
                        renderLoading={() => (
                            <View style={[StyleSheet.absoluteFill, styles.center]}>
                                <ActivityIndicator size="large" color="#ff5a1f" />
                            </View>
                        )}
                    />
                )}
            </SafeAreaView>
        </SafeAreaProvider>
    );
}

const styles = StyleSheet.create({
    screen: { flex: 1, backgroundColor: '#16222e' },
    center: { flex: 1, alignItems: 'center', justifyContent: 'center', gap: 16, padding: 24, backgroundColor: '#16222e' },
    message: { color: '#f2e6cb', fontSize: 16, textAlign: 'center' },
    button: { backgroundColor: '#ff5a1f', paddingHorizontal: 20, paddingVertical: 12, borderRadius: 10 },
    buttonText: { color: '#16222e', fontSize: 16, fontWeight: '600' },
});
