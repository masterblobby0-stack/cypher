/**
 * Generate the initial setup RSC script - Radiax Cloud Connect
 */
private function generateInitialSetupRsc(Router $router, Nas $nas): string
{
    $deviceId = $router->device_id;
    $authKey = $router->auth_key;
    $routerName = $router->name;
    $wgPrivateKey = $router->wg_client_private_key ?? '';
    $wgServerPublicKey = $router->wg_server_public_key ?? '';
    $wgPresharedKey = $router->wg_preshared_key ?? '';
    $wgClientAddress = $router->wg_client_address ?? '';
    $wgEndpoint = $router->wg_endpoint ?? 'vpn.radiaxisp.com:9000';
    
    $endpointParts = explode(':', $wgEndpoint);
    $endpointIp = $endpointParts[0];
    $endpointPort = $endpointParts[1] ?? '9000';
    
    $cloudUrl = route('api.mikrotik.tasks');
    $timestamp = $this->now();

    return <<<'RSC'
#################################################################
#                                                               #
#   ¦¦¦¦¦¦+  ¦¦¦¦¦+ ¦¦¦¦¦¦+ ¦¦+ ¦¦¦¦¦+ ¦¦+  ¦¦+               #
#   ¦¦+--¦¦+¦¦+--¦¦+¦¦+--¦¦+¦¦¦¦¦+--¦¦++¦¦+¦¦++               #
#   ¦¦¦¦¦¦++¦¦¦¦¦¦¦¦¦¦¦  ¦¦¦¦¦¦¦¦¦¦¦¦¦¦ +¦¦¦++                #
#   ¦¦+--¦¦+¦¦+--¦¦¦¦¦¦  ¦¦¦¦¦¦¦¦+--¦¦¦ ¦¦+¦¦+                #
#   ¦¦¦  ¦¦¦¦¦¦  ¦¦¦¦¦¦¦¦¦++¦¦¦¦¦¦  ¦¦¦¦¦++ ¦¦+               #
#   +-+  +-++-+  +-++-----+ +-++-+  +-++-+  +-+               #
#                                                               #
#   CLOUD CONNECT - Automated Router Management                 #
#   https://radiaxisp.com                                       #
#                                                               #
#################################################################
#
RSC
. <<<RSC
#   Site: {$routerName}
#   Cloud ID: {$deviceId}
#   Provisioned: {$timestamp}
#
#   This script establishes a secure connection between your
#   router and Radiax Cloud for automated management.
#
#################################################################

:global radiaxCloudId "{$deviceId}"
:global radiaxCloudKey "{$authKey}"
:global radiaxCloudUrl "{$cloudUrl}"

:local scriptVersion "2.0.0"
:local logTag "RADIAX-CLOUD"

# ---------------------------------------------------------------
#  PHASE 1: SYSTEM PREPARATION
# ---------------------------------------------------------------

:log info "\$logTag: Initializing Radiax Cloud Connect v\$scriptVersion"
:log info "\$logTag: Preparing system for cloud management..."

# Create secure management account
:local mgmtUser "radiax-cloud"
:local mgmtPass "{$router->password}"

:if ([:len [/user find name=\$mgmtUser]] = 0) do={
    /user add name=\$mgmtUser password=\$mgmtPass group=full comment="Radiax Cloud Management Account"
    :log info "\$logTag: Management account created"
} else={
    :log info "\$logTag: Management account exists"
}

:delay 300ms

# ---------------------------------------------------------------
#  PHASE 2: SECURE TUNNEL ESTABLISHMENT
# ---------------------------------------------------------------

:log info "\$logTag: Establishing secure cloud tunnel..."

:local tunnelName "cloud-radiax"
:local tunnelPort 13231

# Create WireGuard tunnel interface
:if ([:len [/interface wireguard find name=\$tunnelName]] = 0) do={
    /interface wireguard add \\
        name=\$tunnelName \\
        listen-port=\$tunnelPort \\
        private-key="{$wgPrivateKey}" \\
        comment="Radiax Cloud Tunnel"
    :log info "\$logTag: Cloud tunnel interface created"
} else={
    :log info "\$logTag: Cloud tunnel interface exists"
}

:delay 300ms

# Configure cloud gateway peer
:if ([:len [/interface wireguard peers find interface=\$tunnelName]] = 0) do={
    /interface wireguard peers add \\
        interface=\$tunnelName \\
        public-key="{$wgServerPublicKey}" \\
        preshared-key="{$wgPresharedKey}" \\
        endpoint-address={$endpointIp} \\
        endpoint-port={$endpointPort} \\
        allowed-address=0.0.0.0/0 \\
        persistent-keepalive=25s \\
        comment="Radiax Cloud Gateway"
    :log info "\$logTag: Cloud gateway peer configured"
}

:delay 300ms

# Assign tunnel address
:if ([:len [/ip address find interface=\$tunnelName]] = 0) do={
    /ip address add \\
        address={$wgClientAddress}/24 \\
        interface=\$tunnelName \\
        comment="Radiax Cloud Tunnel IP"
    :log info "\$logTag: Tunnel IP assigned"
}

:delay 200ms

# Add cloud network route
:if ([:len [/ip route find comment~"Radiax Cloud"]] = 0) do={
    /ip route add \\
        dst-address=10.7.0.0/24 \\
        gateway=\$tunnelName \\
        comment="Radiax Cloud Network"
    :log info "\$logTag: Cloud route added"
}

# ---------------------------------------------------------------
#  PHASE 3: FIREWALL CONFIGURATION
# ---------------------------------------------------------------

:log info "\$logTag: Configuring firewall rules..."

# Allow tunnel establishment
:if ([:len [/ip firewall filter find comment="Radiax-Allow-Tunnel"]] = 0) do={
    /ip firewall filter add \\
        chain=input \\
        action=accept \\
        protocol=udp \\
        dst-port=\$tunnelPort \\
        comment="Radiax-Allow-Tunnel" \\
        place-before=0
}

# Allow cloud management traffic
:if ([:len [/ip firewall filter find comment="Radiax-Cloud-Mgmt"]] = 0) do={
    /ip firewall filter add \\
        chain=input \\
        action=accept \\
        in-interface=\$tunnelName \\
        comment="Radiax-Cloud-Mgmt" \\
        place-before=0
}

:delay 200ms

# ---------------------------------------------------------------
#  PHASE 4: CLOUD SYNC ENGINE
# ---------------------------------------------------------------

:log info "\$logTag: Installing cloud sync engine..."

:local syncScriptName "radiax-cloud-sync"
:local syncInterval 30s

# Remove old sync components
:do { /system script remove [find name=\$syncScriptName] } on-error={}
:do { /system scheduler remove [find name=\$syncScriptName] } on-error={}

:delay 200ms

# Install cloud sync script
/system script add name=\$syncScriptName policy=read,write,policy,test,sensitive dont-require-permissions=yes source="
# Radiax Cloud Sync Engine v2.0
:local logTag \"RADIAX-SYNC\"

# Gather device telemetry
:local sysArch [/system resource get architecture-name]
:local sysVersion [/system resource get version]
:local sysBoard [/system resource get board-name]
:local sysPlatform [/system resource get platform]
:local sysUptime [/system resource get uptime]
:local sysCpu [/system resource get cpu-load]
:local sysMem ((100 - (100 * [/system resource get free-memory] / [/system resource get total-memory])))

# Build sync payload
:local syncData \"{\\\"device_id\\\":\\\"\$radiaxCloudId\\\",\\\"auth_key\\\":\\\"\$radiaxCloudKey\\\",\\\"arch\\\":\\\"\$sysArch\\\",\\\"version\\\":\\\"\$sysVersion\\\",\\\"board\\\":\\\"\$sysBoard\\\",\\\"platform\\\":\\\"\$sysPlatform\\\",\\\"uptime\\\":\\\"\$sysUptime\\\",\\\"cpu\\\":\$sysCpu,\\\"memory\\\":\$sysMem}\"

# Sync with cloud
:do {
    /tool fetch \\
        http-method=post \\
        http-header-field=\"Content-Type:application/json,X-Radiax-Client:RouterOS\" \\
        http-data=\$syncData \\
        dst-path=\"radiax-cloud-cmd.rsc\" \\
        check-certificate=no \\
        url=\$radiaxCloudUrl
    
    :delay 500ms
    
    # Execute cloud commands
    :if ([:len [/file find name=\"radiax-cloud-cmd.rsc\"]] > 0) do={
        /import file-name=\"radiax-cloud-cmd.rsc\"
        :delay 200ms
        /file remove \"radiax-cloud-cmd.rsc\"
    }
    
    :log info \"\$logTag: Cloud sync completed\"
} on-error={
    :log warning \"\$logTag: Cloud sync failed - will retry\"
}
"

:delay 200ms

# Schedule periodic sync
/system scheduler add \\
    name=\$syncScriptName \\
    interval=\$syncInterval \\
    on-event="/system script run \$syncScriptName" \\
    start-time=startup \\
    comment="Radiax Cloud Sync Schedule"

# ---------------------------------------------------------------
#  PHASE 5: FINALIZATION
# ---------------------------------------------------------------

:log info "\$logTag: Finalizing cloud connection..."

# Set system identity tag
:local currentIdentity [/system identity get name]
:if ([:find \$currentIdentity "Radiax"] < 0) do={
    # Don't change identity, just log
    :log info "\$logTag: Router identity: \$currentIdentity"
}

# Configure DNS
/ip dns set servers=8.8.8.8,1.1.1.1 allow-remote-requests=yes

:log info "\$logTag: --------------------------------------------"
:log info "\$logTag: RADIAX CLOUD CONNECT INSTALLATION COMPLETE"
:log info "\$logTag: Cloud ID: \$radiaxCloudId"
:log info "\$logTag: Sync Interval: \$syncInterval"
:log info "\$logTag: --------------------------------------------"

# Perform initial sync
:delay 2s
/system script run \$syncScriptName
RSC;
}