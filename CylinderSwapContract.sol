// SPDX-License-Identifier: MIT
pragma solidity ^0.8.0;

/**
 * @title CylinderSwapContract
 * @dev Smart contract for tracking gas cylinder swaps across multiple companies
 * Supports: Kigaligas, Hash Gas, Meru Gas, Jibu Gas, etc.
 * 
 * This contract stores minimal data on-chain for auditability:
 * - Cylinder deposits (when voucher is created)
 * - Cylinder redemptions (when voucher is used)
 * - Company balances (how many cylinders each company has deposited/redeemed)
 * 
 * Detailed customer data (phone, email, names) is stored off-chain in database
 */

contract CylinderSwapContract {
    
    // =====================================================
    // STRUCTS
    // =====================================================
    
    struct Cylinder {
        uint256 tokenId;           // Unique token ID for this cylinder
        uint256 companyId;         // Company ID (1=Kigaligas, 2=Hash Gas, etc.)
        uint256 cylinderTypeId;   // Type ID (1=6kg, 2=12kg, 3=15kg)
        string serialNumber;       // Physical serial number
        bool isRegistered;         // Is this cylinder registered?
        uint256 registeredAt;      // Timestamp of registration
    }
    
    struct SwapDeposit {
        string voucherId;          // UUID voucher ID from database
        uint256 tokenId;           // Cylinder token ID
        uint256 companyId;         // Company ID
        uint256 branchId;          // Branch ID where deposited
        address customerAddress;   // Customer wallet address (or hash of phone)
        uint256 timestamp;         // When deposit occurred
    }
    
    struct SwapRedemption {
        string voucherId;          // UUID voucher ID from database
        uint256 tokenId;          // Cylinder token ID (new cylinder given)
        uint256 companyId;         // Company ID
        uint256 branchId;          // Branch ID where redeemed
        address customerAddress;   // Customer wallet address
        uint256 timestamp;         // When redemption occurred
    }
    
    struct CompanyBalance {
        uint256 totalDeposits;     // Total cylinders deposited by this company
        uint256 totalRedemptions;  // Total cylinders redeemed by this company
        uint256 netBalance;        // Deposits - Redemptions (can be negative)
    }
    
    // =====================================================
    // STATE VARIABLES
    // =====================================================
    
    address public owner;          // Contract owner (platform admin)
    
    // Mappings
    mapping(uint256 => Cylinder) public cylinders;              // tokenId => Cylinder
    mapping(string => SwapDeposit) public deposits;             // voucherId => Deposit
    mapping(string => SwapRedemption) public redemptions;       // voucherId => Redemption
    mapping(uint256 => CompanyBalance) public companyBalances;  // companyId => Balance
    mapping(uint256 => bool) public registeredCompanies;        // companyId => isRegistered
    
    // Arrays for querying
    string[] public allVoucherIds;
    uint256[] public allTokenIds;
    
    // Counters
    uint256 public totalCylinders;
    uint256 public totalDeposits;
    uint256 public totalRedemptions;
    
    // =====================================================
    // EVENTS
    // =====================================================
    
    event CylinderRegistered(
        uint256 indexed tokenId,
        uint256 indexed companyId,
        uint256 cylinderTypeId,
        string serialNumber,
        uint256 timestamp
    );
    
    event DepositRecorded(
        string indexed voucherId,
        uint256 indexed tokenId,
        uint256 indexed companyId,
        uint256 branchId,
        address customerAddress,
        uint256 timestamp
    );
    
    event RedemptionRecorded(
        string indexed voucherId,
        uint256 indexed tokenId,
        uint256 indexed companyId,
        uint256 branchId,
        address customerAddress,
        uint256 timestamp
    );
    
    event CompanyRegistered(uint256 indexed companyId, string name);
    
    // =====================================================
    // MODIFIERS
    // =====================================================
    
    modifier onlyOwner() {
        require(msg.sender == owner, "Only owner can call this function");
        _;
    }
    
    modifier validCompany(uint256 companyId) {
        require(registeredCompanies[companyId], "Company not registered");
        _;
    }
    
    // =====================================================
    // CONSTRUCTOR
    // =====================================================
    
    constructor() {
        owner = msg.sender;
        
        // Register default companies (can be extended)
        // Company IDs: 1=SP, 2=Oryx, 3=Tahacel, 4=Kigaligas, 5=Hash Gas, 6=Meru Gas, 7=Jibu Gas
        registeredCompanies[1] = true;
        registeredCompanies[2] = true;
        registeredCompanies[3] = true;
        registeredCompanies[4] = true;
        registeredCompanies[5] = true;
        registeredCompanies[6] = true;
        registeredCompanies[7] = true;
    }
    
    // =====================================================
    // FUNCTIONS
    // =====================================================
    
    /**
     * @dev Register a new gas company
     * @param companyId Unique company ID
     */
    function registerCompany(uint256 companyId) public onlyOwner {
        require(!registeredCompanies[companyId], "Company already registered");
        registeredCompanies[companyId] = true;
        emit CompanyRegistered(companyId, "");
    }
    
    /**
     * @dev Register a physical cylinder on the blockchain
     * Called when a new cylinder enters the system
     * @param tokenId Unique token ID for this cylinder
     * @param companyId Company that owns this cylinder
     * @param cylinderTypeId Type ID (1=6kg, 2=12kg, 3=15kg)
     * @param serialNumber Physical serial number on cylinder
     */
    function registerCylinder(
        uint256 tokenId,
        uint256 companyId,
        uint256 cylinderTypeId,
        string memory serialNumber
    ) public onlyOwner validCompany(companyId) {
        require(!cylinders[tokenId].isRegistered, "Cylinder already registered");
        
        cylinders[tokenId] = Cylinder({
            tokenId: tokenId,
            companyId: companyId,
            cylinderTypeId: cylinderTypeId,
            serialNumber: serialNumber,
            isRegistered: true,
            registeredAt: block.timestamp
        });
        
        allTokenIds.push(tokenId);
        totalCylinders++;
        
        emit CylinderRegistered(tokenId, companyId, cylinderTypeId, serialNumber, block.timestamp);
    }
    
    /**
     * @dev Record a cylinder deposit (when customer creates swap voucher)
     * Called from backend when voucher is created
     * @param voucherId UUID voucher ID from database
     * @param tokenId Cylinder token ID being deposited
     * @param companyId Company ID
     * @param branchId Branch ID where deposit occurred
     * @param customerAddress Customer wallet address (or hash of phone number)
     */
    function recordDeposit(
        string memory voucherId,
        uint256 tokenId,
        uint256 companyId,
        uint256 branchId,
        address customerAddress
    ) public onlyOwner validCompany(companyId) {
        require(cylinders[tokenId].isRegistered, "Cylinder not registered");
        require(bytes(deposits[voucherId].voucherId).length == 0, "Voucher already used for deposit");
        
        deposits[voucherId] = SwapDeposit({
            voucherId: voucherId,
            tokenId: tokenId,
            companyId: companyId,
            branchId: branchId,
            customerAddress: customerAddress,
            timestamp: block.timestamp
        });
        
        // Update company balance
        companyBalances[companyId].totalDeposits++;
        companyBalances[companyId].netBalance++;
        
        allVoucherIds.push(voucherId);
        totalDeposits++;
        
        emit DepositRecorded(voucherId, tokenId, companyId, branchId, customerAddress, block.timestamp);
    }
    
    /**
     * @dev Record a cylinder redemption (when customer uses voucher)
     * Called from backend when voucher is redeemed
     * @param voucherId UUID voucher ID from database
     * @param tokenId Cylinder token ID being given to customer (new cylinder)
     * @param companyId Company ID
     * @param branchId Branch ID where redemption occurred
     * @param customerAddress Customer wallet address
     */
    function recordRedemption(
        string memory voucherId,
        uint256 tokenId,
        uint256 companyId,
        uint256 branchId,
        address customerAddress
    ) public onlyOwner validCompany(companyId) {
        require(cylinders[tokenId].isRegistered, "Cylinder not registered");
        require(bytes(deposits[voucherId].voucherId).length > 0, "No deposit found for this voucher");
        require(bytes(redemptions[voucherId].voucherId).length == 0, "Voucher already redeemed");
        
        redemptions[voucherId] = SwapRedemption({
            voucherId: voucherId,
            tokenId: tokenId,
            companyId: companyId,
            branchId: branchId,
            customerAddress: customerAddress,
            timestamp: block.timestamp
        });
        
        // Update company balance
        companyBalances[companyId].totalRedemptions++;
        companyBalances[companyId].netBalance--;
        
        totalRedemptions++;
        
        emit RedemptionRecorded(voucherId, tokenId, companyId, branchId, customerAddress, block.timestamp);
    }
    
    // =====================================================
    // VIEW FUNCTIONS
    // =====================================================
    
    /**
     * @dev Get cylinder information
     */
    function getCylinder(uint256 tokenId) public view returns (
        uint256 companyId,
        uint256 cylinderTypeId,
        string memory serialNumber,
        bool isRegistered
    ) {
        Cylinder memory c = cylinders[tokenId];
        return (c.companyId, c.cylinderTypeId, c.serialNumber, c.isRegistered);
    }
    
    /**
     * @dev Get deposit information
     */
    function getDeposit(string memory voucherId) public view returns (
        uint256 tokenId,
        uint256 companyId,
        uint256 branchId,
        address customerAddress,
        uint256 timestamp
    ) {
        SwapDeposit memory d = deposits[voucherId];
        return (d.tokenId, d.companyId, d.branchId, d.customerAddress, d.timestamp);
    }
    
    /**
     * @dev Get redemption information
     */
    function getRedemption(string memory voucherId) public view returns (
        uint256 tokenId,
        uint256 companyId,
        uint256 branchId,
        address customerAddress,
        uint256 timestamp
    ) {
        SwapRedemption memory r = redemptions[voucherId];
        return (r.tokenId, r.companyId, r.branchId, r.customerAddress, r.timestamp);
    }
    
    /**
     * @dev Get company balance
     */
    function getCompanyBalance(uint256 companyId) public view returns (
        uint256 totalDeposits,
        uint256 totalRedemptions,
        uint256 netBalance
    ) {
        CompanyBalance memory b = companyBalances[companyId];
        return (b.totalDeposits, b.totalRedemptions, b.netBalance);
    }
    
    /**
     * @dev Check if voucher has been deposited
     */
    function isVoucherDeposited(string memory voucherId) public view returns (bool) {
        return bytes(deposits[voucherId].voucherId).length > 0;
    }
    
    /**
     * @dev Check if voucher has been redeemed
     */
    function isVoucherRedeemed(string memory voucherId) public view returns (bool) {
        return bytes(redemptions[voucherId].voucherId).length > 0;
    }
    
    /**
     * @dev Get total number of registered cylinders
     */
    function getTotalCylinders() public view returns (uint256) {
        return totalCylinders;
    }
    
    /**
     * @dev Get total deposits and redemptions
     */
    function getTotalSwaps() public view returns (uint256 depositsCount, uint256 redemptionsCount) {
        return (totalDeposits, totalRedemptions);
    }
}

