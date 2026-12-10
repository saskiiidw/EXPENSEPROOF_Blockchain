const fs = require("fs");
const path = require("path");
const hre = require("hardhat");

async function main() {
  const [deployer] = await hre.ethers.getSigners();
  const network = await hre.ethers.provider.getNetwork();

  console.log("Deploying ExpenseProof contract...");
  console.log("Deployer address:", deployer.address);
  console.log("Network chainId :", network.chainId.toString());

  const ExpenseProof = await hre.ethers.getContractFactory("ExpenseProof");
  const contract = await ExpenseProof.deploy();
  await contract.waitForDeployment();

  const contractAddress = await contract.getAddress();
  const deploymentTx = contract.deploymentTransaction();
  const artifact = await hre.artifacts.readArtifact("ExpenseProof");

  const outputPath = path.join(__dirname, "..", "service", "deployed-contract.json");
  const deploymentInfo = {
    contractName: "ExpenseProof",
    contractAddress,
    chainId: Number(network.chainId),
    networkName: hre.network.name,
    deployer: deployer.address,
    deploymentTxHash: deploymentTx ? deploymentTx.hash : null,
    deployedAt: new Date().toISOString(),
    abi: artifact.abi,
  };

  fs.writeFileSync(outputPath, JSON.stringify(deploymentInfo, null, 2));

  console.log("ExpenseProof deployed to:", contractAddress);
  console.log("Deployment artifact saved to:", outputPath);
}

main().catch((error) => {
  console.error("Deployment failed:", error);
  process.exitCode = 1;
});
